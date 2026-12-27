# Concurrency Testing (MySQL 8.0)

- Test suite: `tests/Concurrency/OrderConcurrencyTest.php`
- Parallel worker: `tests/Concurrency/worker.php`
- Scenarios: **TC-12** (simultaneous customer cancel vs admin approve) and **TC-13** (two customers purchasing the last unit).
- Status: `IMPLEMENTED BUT UNVERIFIED` — executes automatically in the `mysql-concurrency` GitHub Actions job and locally with `RUN_MYSQL_CONCURRENCY=1`.
