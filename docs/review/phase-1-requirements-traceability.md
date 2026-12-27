# Phase 1 Requirements Traceability Matrix

Classifications used strictly:
- `IMPLEMENTED AND VERIFIED`
- `IMPLEMENTED BUT UNVERIFIED`
- `PARTIALLY IMPLEMENTED`
- `BLOCKED`
- `INTENTIONALLY DEFERRED`

| Requirement | Implementation | Automated Test | Verification Status | Remaining Gap |
|---|---|---|---|---|
| CI PHP syntax validation | `.github/workflows/ci.yml` (`php-syntax`) | GitHub Actions `php -l` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI run |
| Fix line 290 fatal error | `tests/Feature/Phase1/OrderLifecycleAcceptanceTest.php` | `TC-16 & TC-17` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI run |
| Laravel Pint clean (66 issues) | 12 seeders/tests formatted | `.github/workflows/ci.yml` (`pint`) | `PARTIALLY IMPLEMENTED` | ~54 untouched legacy files require `./vendor/bin/pint` locally |
| Persistent `carts`/`cart_items` | `Cart`, `CartItem`, `AddToCartAction`, `CartController` | `CartAndCouponTest.php` | `IMPLEMENTED BUT UNVERIFIED` | Legacy `HandleOrdersTest.php` needs CI alignment |
| Legacy pending-order cart migration | `2026_12_23_000001_phase1_completion_schema.php` | Migration CI job | `IMPLEMENTED BUT UNVERIFIED` | Needs SQLite + MySQL upgrade test |
| Atomic checkout & snapshots | `SubmitOrderAction::executeFromCart` | `OrderLifecycleAcceptanceTest.php` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI run |
| Paymentless checkout (TC-20) | `CheckoutRequest`, `SubmitOrderAction`, `checkout.blade.php` | `TC-02 & TC-20` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI run |
| Idempotency key protection (TC-05) | `SubmitOrderAction::executeFromCart` | `TC-05` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI run |
| Order lifecycle & single history | `Approve/Reject/Cancel/Advance*Action`, `OrderObserver` | `TC-06`–`TC-09`, `TC-14` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI run |
| Inventory invariants & locking | `RestoreOrderStockAction`, `SubmitOrderAction` | `OrderConcurrencyTest.php` | `IMPLEMENTED BUT UNVERIFIED` | Needs MySQL 8.0 CI/local run |
| Integer-piastre coupon lifecycle | `CouponValidationService` | `TC-15`, `CartAndCouponTest.php` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI run |
| Egyptian address validation | `CheckoutRequest`, `checkout.blade.php` | `OrderLifecycleAcceptanceTest.php` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI & browser check |
| Suspended account enforcement | `EnsureAccountActive` | `TC-19` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI run |
| Owner-only restrictions & UI | `StaffController`, `StoreSettingsController`, Blade views | `TC-21` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI & browser check |
| Admin/Owner TOTP MFA | `MfaService`, `EnsureMfaVerified`, `MfaController`, views | `AdminMfaTest.php` | `IMPLEMENTED BUT UNVERIFIED` | Pending CI & browser check |
| Submitted order deletion denied | `OrderPolicy::delete`, `Admin\OrderController::destroy` | `TC-22` | `IMPLEMENTED BUT UNVERIFIED` | Legacy `Admin/OrderTest.php` needs update |
| Concurrency (TC-12, TC-13) | `tests/Concurrency/{OrderConcurrencyTest,worker}.php` | MySQL 8.0 CI job | `IMPLEMENTED BUT UNVERIFIED` | Needs MySQL 8.0 execution |
| Browser automation (Playwright) | `playwright.config.js`, `tests/e2e/khalo-phase1.spec.js` | Manual/local Playwright | `PARTIALLY IMPLEMENTED` | Core journeys covered; expand to all 15 journeys after local run |
| HttpRunner workflows | `tests/httprunner/khalo_phase1_flow.yml` | Local HttpRunner | `PARTIALLY IMPLEMENTED` | Expand authenticated CSRF flows locally |
| Payment gateway / COD / Shipping | — | — | `INTENTIONALLY DEFERRED` | Pending owner business decision |
| Returns, refunds, WhatsApp, SMS | — | — | `INTENTIONALLY DEFERRED` | Outside Phase 1 scope |
| Load / stress / perf testing | — | — | `INTENTIONALLY DEFERRED` | Outside Phase 1 scope |
