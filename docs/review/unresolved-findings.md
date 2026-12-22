# Unresolved Findings & Items Requiring Local Execution (Luna 6)

1. **Remaining Laravel Pint issues (~54 legacy files):** Only 12 unambiguous files (`blank_line_after_opening_tag` / trailing whitespace) were edited without a local Pint binary. Run `./vendor/bin/pint` locally against the PR #6 branch, review the diff, and commit formatting-only changes.
2. **Legacy test alignment:** `tests/Feature/HandleOrdersTest.php`, `tests/Feature/AuthorizationTest.php`, and `tests/Feature/Admin/OrderTest.php` still assert pre-Phase-1 behavior (e.g., pending `orders` as active cart, `processing` after checkout, deletable orders). Update outdated expectations without weakening security assertions.
3. **Full browser & HttpRunner expansion:** Starter suites are provided under `tests/e2e/` and `tests/httprunner/`. Expand to all 15 browser journeys and authenticated CSRF HttpRunner workflows once a local Laravel server is running.
4. **Live MySQL 8.0 concurrency verification:** Confirm `tests/Concurrency/OrderConcurrencyTest.php` passes against an isolated MySQL 8.0 database (`RUN_MYSQL_CONCURRENCY=1`).
