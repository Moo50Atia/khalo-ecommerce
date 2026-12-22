# Khalo localhost QA

From the repository root run `sh docker/local/setup.sh` with Docker Compose v2+ and OpenSSL. This builds the app and starts PHP, MySQL 8 and Mailpit. The Laravel development server is for local functional testing only.

- Open http://127.0.0.1:8787 or http://127.0.0.1:8787/products
- Inspect captured emails at http://127.0.0.1:18787
- The local accounts are customer@khalo.test, second@khalo.test, admin@khalo.test and owner@khalo.test. Find their matching E2E passwords in the private .env.docker file. Keep that file local and preserve it across restarts.
- The sample catalog has sizes S (unavailable), M (50) and L (last unit), and coupon LOCAL10. Stock and orders persist. Restarting does not replenish them.
- Rebuild after source changes with the setup command. Stop with `docker compose --env-file .env.docker down`. Leave the named volumes intact.
- If loading an exported image on another machine, run `docker load -i khalo-local-94fcf19.tar.gz` and use `sh docker/local/setup.sh --image` from this checkout. The Compose file also needs mysql:8.0 and axllent/mailpit:v1.27.4.

## Isolated test commands

Only run these from the repository root with the built image available.

    sh docker/local/verify.sh regression
    sh docker/local/verify.sh acceptance
    sh docker/local/verify.sh concurrency

The first two commands use in-memory SQLite. The final command uses a temporary MySQL 8 database on its own internal Docker network. Do not run Laravel's automated test suite in the web container because it inherits the interactive database connection. Browser and HTTP tests target the running app and can change its synthetic records.
