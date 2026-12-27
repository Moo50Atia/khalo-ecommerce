#!/bin/sh
set -eu
[ "$APP_ENV:$DB_HOST:$DB_DATABASE" = "local:db:khalo_local" ] || exit 1
php artisan migrate --force --no-interaction
php docker/local/seed.php
unset E2E_CUSTOMER_PASSWORD E2E_SECOND_PASSWORD E2E_ADMIN_PASSWORD E2E_OWNER_PASSWORD
cd public
exec php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
