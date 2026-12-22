# Coding Standards — Khalo E-commerce

## Style & Static Analysis

- **Formatting**: Enforced with **Laravel Pint** (`./vendor/bin/pint --test`).
- **Static Analysis**: Enforced with **Larastan** (`./vendor/bin/phpstan analyse` using `phpstan.neon`).
- **Localization**: All user-facing storefront, notification, and admin strings belong in `lang/ar/*.php` with full RTL layout support (`dir="rtl"`).

## Engineering Rules

1. **Thin Controllers**: Controllers delegate validation to Form Requests, authorization to Policies, and mutations to Actions/Services.
2. **Server-Authoritative Pricing**: Never trust prices, discounts, totals, or stock status sent from the client. Always recalculate in integer piastres on the server.
3. **Explicit State Transitions**: Use backed PHP Enums (`OrderStatus`) and guard every transition inside a database transaction with row-level locking (`lockForUpdate()`).
4. **Post-Commit Side Effects**: Dispatch email notifications only after successful database commits (`DB::afterCommit` / `afterCommit()`), so notification failures never roll back orders or inventory.
5. **No Permanent Order Deletion**: Submitted orders must never expose a delete endpoint in the administration panel.
6. **Zero Weakened Tests**: Never skip, silence, or weaken automated tests to pass quality gates.
