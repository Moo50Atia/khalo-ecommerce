# Remaining Limitations & Unverified Items — Khalo E-commerce

- **Sandbox PHP/Composer availability**: This assistant environment does not have PHP, Composer, or MySQL installed locally, so automated test execution, Laravel Pint, Larastan, and genuine MySQL multi-connection concurrency tests (`TC-12`, `TC-13`) must be confirmed via **GitHub Actions CI**.
- **Legacy tests referencing `payment_method` / `processing` status**: Existing tests created before Phase 1 corrections (such as `HandleOrdersTest.php` and `Admin/OrderTest.php`) should be inspected in CI logs to ensure assertions match the new `awaiting_approval` and `destroy -> 403` business rules.
- **Persistent `carts` table cutover**: The `carts` and `cart_items` tables and models are migrated and ready, while active cart actions continue to run cleanly against unsubmitted pending `orders` for zero-regression compatibility until a controlled data migration step flips active reads/writes to `carts`.
- **Admin MFA enforcement UI**: Database columns (`mfa_enabled`, `mfa_confirmed_at`) are in place; TOTP enrollment/challenge UI remains to be completed prior to public launch.
- **Browser tests (Dusk / Playwright) & HttpRunner**: Pending execution inside CI with a headless browser runner.
