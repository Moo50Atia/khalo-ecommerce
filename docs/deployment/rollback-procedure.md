# Rollback Procedure — Khalo E-commerce

1. Enable maintenance mode: `php artisan down --retry=60`.
2. Switch to the previous verified release tag: `git checkout <previous-stable-tag>`.
3. Roll back the last migration batch: `php artisan migrate:rollback --step=1 --force`.
4. Rebuild autoloader and clear caches: `composer install --no-dev --optimize-autoloader && php artisan optimize:clear`.
5. Restore DB snapshot if schema/data rollback requires it, then run `php artisan up`.
