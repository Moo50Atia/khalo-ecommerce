# Local Verification Guide (Luna 6 Handoff)

## Prerequisites
- PHP `^8.2` (8.3 recommended) with extensions: `bcmath`, `ctype`, `curl`, `dom`, `exif`, `gd`, `iconv`, `intl`, `libxml`, `mbstring`, `pcntl`, `pdo`, `pdo_mysql`, `pdo_sqlite`, `soap`, `sqlite`, `xml`, `zip`
- Composer 2.x
- Node.js 20.x & NPM
- MySQL 8.0 (isolated test database only)

## Commands (run on `sprint-phase1-corrections`)

```bash
# 1. Install dependencies & build frontend
composer install --no-interaction --prefer-dist
npm ci && npm run build

# 2. PHP syntax validation
find app bootstrap config database routes tests -path 'bootstrap/cache' -prune -o -type f -name "*.php" -print0 | xargs -0 -n1 php -l

# 3. Environment setup (safe local testing only)
cp .env.example .env
php artisan key:generate
touch database/database.sqlite

# 4. SQLite migrate / rollback / re-migrate
DB_CONNECTION=sqlite DB_DATABASE=database/database.sqlite php artisan migrate --force
DB_CONNECTION=sqlite DB_DATABASE=database/database.sqlite php artisan migrate:rollback --force
DB_CONNECTION=sqlite DB_DATABASE=database/database.sqlite php artisan migrate --force

# 5. Pint & Larastan
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=1G --no-progress

# 6. Dependency audits
composer audit --locked --no-interaction
npm audit --audit-level=high

# 7. Automated tests (Phase 1 & full regression)
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=':memory:' php artisan test tests/Feature/Phase1 --compact
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=':memory:' php artisan test --compact

# 8. Genuine MySQL 8.0 concurrency tests (TC-12 & TC-13)
APP_ENV=testing DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=khalo_concurrency_test DB_USERNAME=root DB_PASSWORD='' php artisan migrate:fresh --force
APP_ENV=testing DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=khalo_concurrency_test DB_USERNAME=root DB_PASSWORD='' RUN_MYSQL_CONCURRENCY=1 php artisan test tests/Concurrency/OrderConcurrencyTest.php --compact

# 9. Playwright E2E (against running local test server)
npx playwright test

# 10. HttpRunner (against running local test server)
HR_BASE_URL=http://127.0.0.1:8000 hrun tests/httprunner/khalo_phase1_flow.yml
```
