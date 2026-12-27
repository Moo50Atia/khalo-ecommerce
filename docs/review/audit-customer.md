# Storefront and customer audit

## Scope and environment

Reviewed the routes in `routes/web.php`, `routes/auth.php` and `routes/user.php`, their controllers, requests, policies and views. The audit used a separate local Docker Compose project, MySQL database, uploads volume and Mailpit instance. Browser mutations used synthetic customer accounts and an isolated synthetic article. The app served current source and freshly built frontend assets. No external contact, payment processing, production data or load testing was performed.

The administrative blog management routes are covered by the admin audit. Authentication and profile routes are shared with staff, with staff-specific behavior covered separately by the admin audit.

## Route and control coverage

Evidence key: **Browser** means a real Chromium journey. **Feature** means isolated Laravel tests. **Review** means source inspection where no dedicated browser assertion was added.

| Route and screen | Controls, validation and permissions | Evidence |
| --- | --- | --- |
| `GET /` | Browse catalog and product links, featured products and reviews. Public. | Browser, public pages |
| `GET /products`, `GET /products/search` | Search and maximum price; search length up to 255 and nonnegative price. Inactive products excluded. Pagination links where present. | Browser search, Feature catalog filters and invalid price |
| `GET /products/{product}` | Product detail, option selector, add to cart, wishlist and review. Inactive product returns 404. Unavailable variants are disabled. Guests sign in to shop. | Browser shopping, wishlist, review; Feature stock and access tests |
| `POST /products/{product}/wishlist` | Signed-in customer only, repeated adds remain one entry. | Browser add, Feature ownership |
| `POST /products/{product}/review` | Signed-in customer only, rating 1–5 and optional comment up to 1,000 characters, duplicate review prevented. | Browser submit, Feature validation and duplicate |
| `GET /blogs` | Featured and paginated article links. Public. No external carousel scripts required. | Browser listing and article navigation |
| `GET /blogs/{blog}` | Published articles only, draft returns 404. Login link for guests and rating form for signed-in users. | Browser article, Feature draft and guest checks |
| `POST /blogs/{blog}/rate`, `DELETE /blogs/reviews/{review}` | Rating 1–5, update existing rating; review deletion restricted to owner or authorized staff with verified MFA. | Browser create/update, Feature validation and ownership |
| `GET /about`, `GET /contact`, `GET /faq`, `GET /policy` | Public information. FAQ disclosures open and close. Contact shows an unavailable state because there is no configured support workflow. | Browser page loads, Review disclosures and contact |
| `GET/POST /register` | Name, email, password confirmation and optional phone. Unique email and validation; role cannot be elevated through registration. | Browser synthetic registration, Feature role escalation rejection |
| `GET/POST /login`, `POST /logout` | Credentials, active account, rate limiting, session regeneration and logout. Customer retains intended destination. Staff goes through admin dashboard and MFA. | Browser login/logout, Feature inactive accounts, invalid credentials and staff redirects |
| `GET/POST /forgot-password`, `GET /reset-password/{token}`, `POST /reset-password` | Email request, local reset link, token and confirmed password. | Browser Mailpit reset and subsequent login, existing auth Feature tests |
| `GET /verify-email`, `POST /email/verification-notification`, `GET /verify-email/{id}/{hash}` | Optional verification prompt, resend with throttling and signed owner-bound link. Registration does not require verification or automatically send a verification message. | Browser resend and signed link through local Mailpit, existing auth Feature tests |
| `GET/POST /confirm-password` | Authenticated password confirmation. | Existing auth Feature tests |
| `PUT /password` | Authenticated current password and confirmed new password. | Browser password update, existing auth Feature tests |
| `GET /profile/edit`, `PATCH /profile/update-personal` | Personal name and unique lowercase email. Changing email clears its verified timestamp. | Browser profile edit, existing profile Feature tests |
| `PATCH /profile/update-address` | Customer-only address form, required street/city/state/country/postal code, optional second line. Staff cannot self-assign authorization cities. | Browser edit, existing profile and address Feature tests |
| `DELETE /profile/delete` | Password confirmation. Accounts with orders cannot be deleted, staff self-deletion forbidden. | Browser order-owner denial, Feature guard and preserved order |
| `GET /user/dashboard` | Customer-only recent orders and wishlist count, order links and lifecycle labels. | Feature dashboard and status |
| `GET /user/wishlist`, `DELETE /user/wishlist` | Customer-only list and removal scoped to the signed-in user. | Browser add/remove, Feature cross-account protection |
| `GET/POST /user/cart`, `PUT /user/cart/{id}`, `DELETE /user/cart/{id}` | Customer-only cart, product/variant matching, available stock, quantity 1–99, item ownership, remove and checkout link. | Browser add/remove/re-add and checkout, existing Phase 1 Feature tests |
| `POST/DELETE /user/cart/coupon` | Apply/remove code, validity dates, minimum amount, product scope and usage limits. | Existing Phase 1 Feature tests; no dedicated coupon browser assertion in the new spec |
| `GET /user/choes-variant?product_id=…` | Customer-only variant form. Product must exist and be active. Unavailable options disabled, no submission when all are unavailable. | Feature valid, unavailable and missing product parameter |
| `GET/POST /user/checkout/{id}` | Owned cart, required delivery fields and Egyptian phone validation, optional instructions/notes/coupon, idempotency key, stock validation. No payment method chosen. | Browser submit, existing Phase 1 Feature tests for validation, duplicate submissions and ownership |
| `GET /user/orders`, `GET /user/order-details/{id}` | Customer order list, details and lifecycle label, ownership checks. Cancel form shown only before approval. | Browser list and details, Feature other-customer denial |
| `GET /user/orders/{id}/tracking`, `POST /user/orders/{id}/cancel` | Owner-only timeline and cancellation, optional reason up to 500 characters, stock restoration on cancellation. | Browser tracking and cancel, Feature ownership and existing lifecycle tests |

Framework health and local storage routes are infrastructure routes, not customer forms. Staff-only screens and permissions are recorded in the admin audit.

## Confirmed corrections

- Customer success and validation messages now appear in the shared layout.
- Tracking shows lifecycle status and history labels consistently with order details and listing.
- Account deletion returns a validation error before logout when an order must be preserved.
- Staff login goes through the dashboard MFA gate, while customer intended redirects remain intact.
- Blog listing no longer loads external scripts and uses accessible article links and responsive cards.
- Dashboard order labels and the alternate variant selector now reflect lifecycle and availability.
- Product creation now requires an initial option and nonnegative stock. Staff inventory adjustments require a reason, are logged with the actor and previous/new balances, and stock cannot be changed through the variant detail edit form.
- FAQ disclosures work without JavaScript and describe the implemented order workflow.
- Contact shows that messaging is unavailable and removes the unverified address and inert form.

## Repeatable checks

Run the Laravel feature suite using the repository's isolated test configuration. The focused tests are in `tests/Feature/CustomerPlatformAuditTest.php` and `tests/Feature/Auth/AuthenticationTest.php`.

From the repository root, start the separate audit stack with Docker Compose v2 and OpenSSL installed. It uses its own project, database and uploads volumes, and loopback ports 8877 and 18877. The setup creates a private environment file under `~/.config/khalo-customer-audit/env` by default. Set `KHALO_AUDIT_ENV` to use another location. Re-running setup preserves the existing data and credentials.

```sh
sh docker/audit/setup.sh
npm ci
npx playwright install chromium
```

The customer browser spec uses newly registered synthetic accounts and is skipped unless both environment variables match. For an installed Chrome channel, set `E2E_BROWSER_CHANNEL=chrome`.

```sh
E2E_AUDIT_LOCAL=1 E2E_BASE_URL=http://127.0.0.1:8877 \
  npx playwright test tests/e2e/customer-platform-audit.spec.js --reporter=list
```

Mailpit must listen on loopback port 18877 and the app must generate links for port 8877. The spec disables screenshots and traces to avoid retaining reset links or credentials.

The same spec includes a new-product checkout journey. It runs only when disposable owner email, password and TOTP values are supplied through `E2E_AUDIT_OWNER_EMAIL`, `E2E_AUDIT_OWNER_PASSWORD` and `E2E_AUDIT_OWNER_TOTP` with `E2E_ADMIN_AUDIT=1`. The owner must already be enrolled for MFA on the isolated audit stack. This journey creates a synthetic product through the staff form, records a reasoned stock adjustment, then registers a synthetic customer, places an order and cancels it.

```sh
E2E_AUDIT_LOCAL=1 E2E_ADMIN_AUDIT=1 E2E_BASE_URL=http://127.0.0.1:8877 \
  E2E_AUDIT_OWNER_EMAIL="$E2E_AUDIT_OWNER_EMAIL" \
  E2E_AUDIT_OWNER_PASSWORD="$E2E_AUDIT_OWNER_PASSWORD" \
  E2E_AUDIT_OWNER_TOTP="$E2E_AUDIT_OWNER_TOTP" \
  npx playwright test tests/e2e/customer-platform-audit.spec.js \
    --grep "staff creates an inventoried product" --reporter=list
```

To run the Phase 1 spec against the isolated seeded fixtures, load the private environment in the current shell and supply the generated fixture passwords. The second-customer journey changes only its local fixture.

```sh
set -a
. "${KHALO_AUDIT_ENV:-${XDG_CONFIG_HOME:-$HOME/.config}/khalo-customer-audit/env}"
set +a
E2E_AUDIT_LOCAL=1 E2E_BASE_URL=http://127.0.0.1:8877 \
  E2E_CUSTOMER_PASSWORD="$E2E_CUSTOMER_PASSWORD" \
  E2E_ADMIN_PASSWORD="$E2E_ADMIN_PASSWORD" \
  E2E_SECOND_EMAIL=second@khalo.test \
  E2E_SECOND_PASSWORD="$E2E_SECOND_PASSWORD" \
  npx playwright test tests/e2e/khalo-phase1.spec.js --reporter=list
```

Stop the audit services while retaining their volumes with the following command.

```sh
docker compose --env-file "${KHALO_AUDIT_ENV:-${XDG_CONFIG_HOME:-$HOME/.config}/khalo-customer-audit/env}" -f docker/audit/compose.yaml stop
```

## Limits

- Contact messaging has no backend or verified destination. The page reports its unavailability.
- Email verification is optional and is not enforced at registration or checkout.
- The browser checks use desktop and a 390 × 844 mobile viewport in Chromium. Other browser engines, assistive technology and physical devices were not tested.
- Coupon and cross-account denial paths have automated feature coverage, with no dedicated browser assertion for every error message.
- No real payment gateway is implemented or exercised in this checkout flow.

## Final verification

- Full PHP suite: 242 passed, 1,882 assertions.
- Phase 1 acceptance suite: 23 passed, 146 assertions.
- Pint: 291 files passed. Larastan: no errors.
- MySQL migration rollback/remigrate and concurrency checks: 2 passed, 23 assertions.
- Final Chromium integration run: 10 passed, including desktop/mobile customer journeys, authenticated admin routes and the synthetic product → variant → reasoned stock adjustment → customer checkout/cancel journey.
- The source-bound audit stack remains running on loopback port 8877 with disposable data. Evidence logs are kept under `/tmp/khalo-audit-20261226/` and are not part of the checkout.
