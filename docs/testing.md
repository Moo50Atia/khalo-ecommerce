# Verification and test plan

## Pre-repair results recorded on 22 December 2026

| Check | Result |
| --- | --- |
| Composer install | Passed with PHP 8.3. The locked packages rejected PHP 8.5. |
| npm ci and npm run build | Passed. |
| php artisan route:list | Passed after removal of the conflicting vendor inventory controller. |
| Fresh SQLite migration | Passed with a temporary PHP 8.3 PDO SQLite extension. SQLite skips full-text indexes and stored procedures in both migration directions. |
| php vendor/bin/pest tests/Feature/Auth/RegistrationTest.php | 6 passed, 22 assertions, including customer role assignment and absence of marketplace routes. |
| php vendor/bin/pest | **100 failed, 62 passed** on in-memory SQLite. Browser, load and production-engine checks have not run. |

The import initially produced 179 failures and 7 passes. SQLite could not create the full-text indexes, blocking most feature tests. Counts cannot be compared directly because marketplace tests were retired and registration checks added. Keep the remaining failures visible.

Start with [ProductFactory](../database/factories/ProductFactory.php), which assumes a category exists. Its setup fails before multiple cart assertions run. Fix required relationships in order and coupon fixtures, policy mocks, password reset's missing remember_token and stale route expectations. Distinguish fixture errors from application defects by rerunning each group after setup succeeds.

## Recommended tools

- Use Pest with [Laravel database tests](https://laravel.com/docs/12.x/database-testing) for business rules. Retain [HttpRunner](https://github.com/httprunner/httprunner) for deployed HTTP smoke checks. Capture cookies and CSRF state across the Blade flow.
- Use the installed Dusk setup for the first mobile-width and desktop browser journeys. Consider [Playwright](https://playwright.dev/docs/intro) for a cross-browser matrix and traces. Pick one browser suite to maintain. Cover select variant → cart → checkout → confirmation → staff dispatch → customer tracking.
- On each change, run the build, Pest, Pint in check mode, Composer and npm audits. Introduce [Larastan](https://github.com/larastan/larastan) gradually and reject new errors. Record query counts for product lists and order history to catch N+1 regressions.

## Database and concurrency

Run fresh migrations and rollback on a disposable instance matching production. Check product → category → variant, user → address, cart → item → SKU, order → history, coupon usage and inventory movements. Verify foreign keys, decimals, unique identifiers, delete behavior, indexes and stored procedures. Confirm an archived product cannot erase a historical order.

Use [k6 thresholds](https://grafana.com/docs/k6/latest/using-k6/thresholds/) on isolated staging with fake customers, disabled outbound mail and sandbox payments. Suggested initial experiments follow. These targets are proposals, not measured capacity.

1. Warm up with one shopper. Step through 10, 50 and 100 virtual users for five minutes each. Start with 70% browsing, 20% cart and 10% checkout. Use separate sessions. Report requests per second, p95/p99 latency, errors, database connections, slow queries, lock waits, CPU and queue delay.
2. Start with p95 under 500 ms for browsing and 1.5 seconds for checkout, with fewer than 1% unexpected errors. Stop on data corruption or sustained saturation. Repeat the highest stable level for 30 minutes and check recovery.
3. Synchronize 20 buyers on one remaining SKU. Require one successful reservation and zero negative stock. Repeat a single checkout and payment notification concurrently. Require one order, one deduction and one fulfillment. Check cancellation returns stock once.
4. Save the commit, machine size, database version, dataset, workload, duration and threshold results. Recheck against expected peak traffic before claiming a capacity figure.

## Controlled comparison before repairs

| Export | Passed | Failed |
| --- | ---: | ---: |
| Original a1caf83 | 7 | 179 |
| Original with only the two SQLite guards | 66 | 120 |
| Khalo 6818023 | 62 | 100 |

On PHP 8.3 with in-memory SQLite, 98 of the 100 failing Khalo test names also failed in the compatibility run. The two other cases expected vendor administration pages that Khalo removed. Shared names do not prove identical causes. Preserve coverage when updating stale tests and assert that retired endpoints stay absent.

## Acceptance procedure for the current repair

The Gemini testing review recommends fast Laravel tests for business behavior and independent checks at the HTTP, browser and database boundaries. Use a disposable checkout, generated application key, synthetic records, local mail and no connected payment service. Never migrate or load-test a live database.

1. Install locked dependencies with Composer and npm. Run `npm run build`, `php artisan route:list`, PHP syntax checks and `php artisan view:cache`. Record runtime and database versions.
2. Run `php vendor/bin/pest` without filters. Repeat to expose random factory failures. Record passed, failed, warnings and skipped counts. Do not mask failures by filtering, accepting arbitrary statuses or disabling middleware.
3. On an empty disposable database run migrate, rollback, migrate again and seed. Use SQLite for fast feedback and MySQL-compatible storage for engine-specific indexes, routines, foreign keys and locks. Verify the schema after rollback and check relationships after seeding.
4. Exercise the running app with HTTP requests and a real browser. Check public browsing, login, registration, authenticated paths and denied access. Verify visible content and errors, not just response codes. Use HttpRunner when available and Playwright or Dusk for the browser. Do not count a missing journey as passed.
5. Review changed code with Pint, Larastan, dependency audits and focused regression assertions. Consider Pest architecture tests for module boundaries and mutation tests for arithmetic after baseline stabilization.
6. Run a short local concurrency smoke test on safe read paths. Record users, duration, errors and latency. The longer staged k6 plan above requires representative infrastructure. Test money and stock races only on disposable fixtures once those operations exist.
7. Publish results with scope, failures and unexecuted checks. Require a passing full suite and clean critical journeys for stabilization approval. Production approval additionally needs representative load, verified security controls and complete order workflows.

The research agents evaluated public references. Their recommendations are inputs to this procedure, not execution results.
