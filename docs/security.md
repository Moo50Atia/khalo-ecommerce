# Security requirements before taking orders

This is a defensive code review and acceptance checklist. No penetration testing was performed.

## Access control

Follow [OWASP authorization guidance](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) and [Laravel policies](https://laravel.com/docs/12.x/authorization). Start with two unrelated shoppers, an anonymous visitor and a staff account in an isolated test database.

| Resource | Required behavior | Evidence to collect |
| --- | --- | --- |
| Account and roles | Public signup always creates a customer. Restrict staff provisioning, require staff MFA and enforce suspended status. | Signup role tests pass. Verify staff-only actions and session invalidation separately. |
| Cart lines | Resolve each line through the authenticated owner's pending cart. Reject edits after submission. | A denied edit or removal leaves both customers' quantities and totals unchanged. |
| Orders and addresses | Check ownership on every read and write. Use distinct permissions for checkout, shipment and refunds. | Prove one customer can check out once and cannot see another customer's tracking, contact details or receipt. |
| Admin | Limit catalog, fulfillment and refund powers to assigned staff. Review the inherited superadmin bypass and city filters. | Log actor, action and outcome for sensitive changes. Confirm role changes take effect on active sessions. |

The [order repository](../app/Repositories/OrderRepository.php) updates and removes lines by ID alone. The [controller](../app/Http/Controllers/HandleOrdersControler.php) accepts submitted prices. Fix line scoping and pricing before enabling customer updates. Keep order history readable after account removal without retaining unnecessary personal data.

## Money and stock

Use [OWASP gateway integration guidance](https://cheatsheetseries.owasp.org/cheatsheets/Third_Party_Payment_Gateway_Integration_Cheat_Sheet.html). Calculate prices, coupons, shipping and tax from trusted records. Check stock within a transaction. Record an idempotency key and unique provider event IDs. Verify provider signatures, order, currency, amount and final payment status server-side. A redirect alone must never authorize dispatch. For cash on delivery, track collection and reconciliation separately.

## Files and operations

Apply [OWASP upload controls](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html) to catalog and profile images. Limit type, bytes and dimensions, decode and re-encode accepted images, and generate filenames. Keep private data outside the public disk. Review TLS, CSRF, cookie flags, throttling, secret rotation, log redaction, backup restore and debug settings before deployment. Keep real customer data out of fixtures.

## Security review procedure

Gemini recommended [OWASP ASVS](https://asvs.owasp.org/) as a requirements checklist. Keep a record for each control with the route, actor, expected outcome, test and last verification date. The following checks use disposable data only.

| Boundary | Positive control | Negative control | Required invariant |
| --- | --- | --- | --- |
| Signup and session | A customer can sign in and log out. | Public requests for staff roles are rejected. | No privileged account or reusable logged-out session. |
| Customer records | Owner reads their order and updates an open cart. | A second customer requests the same record. | Refusal without disclosure or database changes. |
| Catalog and staff | Authorized staff can manage permitted records. | An ordinary customer requests staff actions. | Authorization runs before writes, including nested relationships. |
| Totals and quantities | A valid line uses the current product and variant. | Reject unrelated variants and non-positive quantities. | Client-supplied prices never determine persisted totals. |
| Checkout | A valid cart can progress once. | A repeated submission or invalid status is refused or returns the prior result. | No duplicate order or stock movement. |
| Upload and logging | Safe images can be displayed. | Invalid uploads fail before persistence. | No private file or raw credentials in public paths or logs. |

### Release review

1. Run the authorization and ownership tests, then the complete suite. Review denied responses and database assertions together.
2. Review role changes, account suspension, session expiry, login throttling, password recovery and access to audit history. Limit production debug tools to local environments.
3. Triage dependency advisories by affected package, deployed version and reachable code. Record the fix or an explicit exception with an owner and review date.
4. Before integrating a provider, determine payment compliance scope with the provider. Verify signatures, replay handling, delayed payment and refund limits in its sandbox. Keep card data outside Khalo.

Block release for a confirmed cross-account read or write, unauthorized privilege change, incorrect financial total, duplicate fulfillment or exposed secret. A passing unit suite alone cannot establish compliance.
