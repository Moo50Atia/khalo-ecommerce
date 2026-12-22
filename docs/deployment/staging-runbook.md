# Private Staging Deployment & Rollback Runbook — Khalo E-commerce

## 1. Pre-Deployment Checklist

1. Confirm all GitHub Actions CI checks pass on the target release commit (Pest tests, migrate/rollback, Larastan, Pint, Composer Audit, npm Audit).
2. Copy `.env.staging.example` to `.env` on the private staging server and set strong unique credentials (`APP_KEY`, `DB_PASSWORD`, mail sandbox SMTP).
3. Ensure `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, and HTTPS is enforced.
4. Restrict staging access behind HTTP Basic Auth, VPN, or IP allowlist and disallow indexing (`robots.txt`).

## 2. Deploy & Migrate

```bash
php artisan down --retry=60
git fetch --all && git checkout <release-tag>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

## 3. Backup & Restore Verification

```bash
# Backup
mysqldump --single-transaction khalo_staging > backup_$(date +%Y%m%d_%H%M%S).sql

# Restore drill (into a scratch DB)
mysql khalo_staging_restore_check < backup_<timestamp>.sql
```

## 4. Rollback Procedure

```bash
php artisan down --retry=60
git checkout <previous-stable-tag>
php artisan migrate:rollback --step=1 --force
composer install --no-dev --optimize-autoloader
php artisan config:clear && php artisan route:clear && php artisan view:clear
php artisan up
```
