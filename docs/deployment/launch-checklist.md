# Launch & Staging Review Checklist — Khalo E-commerce

## Phase 1 Staging Definition of Done

- [ ] Administrator creates a product with multiple variants (e.g., Color & Size) and stock quantities.
- [ ] Customer browses the Arabic RTL storefront and discovers the product.
- [ ] Customer signs in, selects a variant, and adds it to the persistent cart.
- [ ] Customer submits an order request without requiring an active payment gateway.
- [ ] Variant inventory is deducted atomically and recorded in `inventory_movements`.
- [ ] Customer can cancel an order while in `awaiting_approval` and stock restores once.
- [ ] Administrator approves an order into `preparing`; customer cancellation is disabled.
- [ ] Administrator advances statuses (`ready_for_delivery`, `shipped`, `delivered`) or cancels pre-dispatch.
- [ ] All sensitive actions are logged in `activity_logs` and `order_status_history`.
- [ ] All 22 mandatory scenarios (`TC-01`–`TC-22`) pass automated verification.
- [ ] Database backup/restore and rollback procedures are verified on private staging.

## Public Launch Gate (Blocked Until Business Confirmation)

Public launch requires explicit approval after confirming with Khalo:
- [ ] Payment methods, provider, and cash-collection rules.
- [ ] Delivery company, shipping fees, and governorate coverage.
- [ ] Returns, refunds, and exchange policies.
- [ ] Tax configuration.
- [ ] Final brand identity, logo, photography, and Arabic legal copy.
