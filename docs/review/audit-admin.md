# Admin and owner audit

Coverage tracked in this file; the isolated loopback QA stack on port 8877 used disposable admin and owner accounts. Credentials and TOTP data stay outside the checkout.

## Route groups and results

| Registered routes | Evidence and status |
| --- | --- |
| Dashboard GET | Desktop/mobile verified admin and owner route checks passed. Server-rendered chart, no third-party chart fetch. |
| Products index/create/show/edit/store/update/delete and variants POST/PUT/PATCH stock | Chromium created, edited and archived a synthetic product. A second browser flow created/edited a variant, adjusted stock with a reason, checked out, and canceled through the storefront. Feature tests cover initial variant/stock, nested variant add/edit, reasoned adjustment and price decreases. Archive preserves history. City-scoped admin creation is blocked with owner guidance. Routes are POST /admin/products/{product}/variants, PUT /admin/products/{product}/variants/{variant}, and PATCH /admin/products/{product}/variants/{variant}/stock. They enforce product/city scope. |
| Categories index/create/show/edit/store/update/delete | Browser create/edit passed. Delete with attached product blocked. Feature validation/guard passes. |
| Coupons index/create/show/edit/store/update/delete | Browser CRUD passed with synthetic coupon. Feature validation passes. |
| Blogs index/create/show/edit/store/update/delete | Browser CRUD passed with synthetic post. Feature CRUD passes. Author choices and submitted author IDs are scoped. |
| Users index/create/show/edit/store/update/delete/check-email | Browser CRUD passed with synthetic customer. Feature CRUD, validation, staff isolation and retained-history deletion tests pass. Regular admins cannot modify staff or promote customers. |
| Orders index/show/edit/update/delete | Browser route load and feature list/detail/update/deletion checks pass. Edit is notes-only. |
| Order approve/reject/cancel/advance POST | Feature tests cover transitions and reject out-of-city orders. Browser approved, denied post-approval customer cancellation, advanced through delivery, canceled and rejected separate orders. Mailpit had 10 messages for the disposable customer. |
| Inventory GET | Browser load passed. Read-only movement history. |
| Activity logs GET | Owner loads; admin denied with 403 in browser and feature test. |
| Owner staff GET/POST/toggle-status PATCH | Owner page loads; backend validation and non-owner denial pass. Chromium created a disposable admin, confirmed first-login enrollment, used a recovery code to pass the challenge, suspended the account through owner UI, and verified session invalidation. |
| Owner settings GET/PUT | Owner page loads; admin denied. Feature validation/update passes. Browser saved a temporary value, restored all original values and verified them. |
| MFA setup/confirm/challenge/verify/recovery/disable | Existing admin and owner accounts enrolled and completed real UI TOTP challenge earlier. Features cover recovery/disable and invalid codes. A newly created disposable admin completed first-login enrollment and a recovery-code challenge in Chromium. |

## Security and behavior changes

- Mandatory MFA and session verification bound to the authenticated user. Rate limits, protected recovery regeneration/disable, no MFA replacement without verification.
- Owner-only activity history and settings/staff routes.
- City-scoped direct order lifecycle actions and author choices.
- Admin cannot view or modify staff, promote customers, or delete retained user records. City-scoped admins cannot create unassigned products or users and see owner guidance.
- Product deletion archives to preserve commerce history. Category deletion is blocked while products or child categories exist.
- Removed external dashboard chart/avatar requests and nonfunctional export controls.

## Verification

SQLite in-memory admin/MFA/lifecycle plus variant suite: 60 passed, 332 assertions. New admin audit tests: 8 passed, 70 assertions. Variant/admin security tests: 11 passed, 107 assertions. Browser CRUD passed for categories, products, coupons, blogs and customers. Mobile navigation/filter passed. Authenticated admin/owner route spec passed 2/2. Owner settings browser save and exact restoration passed. Fresh order lifecycle and Mailpit passed with 10 messages.

Run focused tests from the checkout:

    APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync MAIL_MAILER=array php vendor/bin/pest tests/Feature/Admin tests/Feature/Phase1/AdminMfaTest.php tests/Feature/Phase1/OrderLifecycleAcceptanceTest.php

Repeatable authenticated route checks are in tests/e2e/admin-platform-audit.spec.js. It requires explicit E2E_ADMIN_AUDIT=1, loopback E2E_BASE_URL and disposable E2E_AUDIT_ADMIN_* / E2E_AUDIT_OWNER_* credentials and TOTP values through private environment variables. E2E_CHROMIUM_EXECUTABLE_PATH selects a locally installed browser if needed. The test emits no credentials.

## Remaining gaps

- The inventory history page is read-only. Variant stock adjustments are available on the product detail screen with a required reason.
- Browser validation did not cover every invalid field combination on every form. Request-level feature tests cover the core validation, scope, retention, MFA and lifecycle paths.
