#!/bin/sh
# Disposable test containers only. No connection or volume shared with the web stack.
set -eu
image=khalo-local:94fcf19
export APP_KEY="base64:$(openssl rand -base64 32)"
export APP_ENV=testing CACHE_STORE=array SESSION_DRIVER=array MAIL_MAILER=array QUEUE_CONNECTION=sync
run_php() {
    docker run --rm --network "$network" -e APP_ENV -e APP_KEY -e CACHE_STORE -e SESSION_DRIVER \
        -e MAIL_MAILER -e QUEUE_CONNECTION -e DB_CONNECTION -e DB_HOST -e DB_DATABASE \
        -e DB_USERNAME -e DB_PASSWORD -e RUN_MYSQL_CONCURRENCY "$image" php "$@"
}
case "${1:-}" in
    regression|acceptance)
        network=none
        export DB_CONNECTION=sqlite DB_DATABASE=:memory: RUN_MYSQL_CONCURRENCY=0
        unset DB_HOST DB_USERNAME DB_PASSWORD
        if [ "$1" = acceptance ]; then
            run_php artisan test tests/Feature/Phase1 --compact
        else
            run_php artisan test --compact
        fi
        ;;
    concurrency)
        network="khalo-qa-$(openssl rand -hex 8)"
        export DB_HOST=isolated-db DB_DATABASE=khalo_concurrency_test DB_CONNECTION=mysql
        export DB_USERNAME=khaloqa DB_PASSWORD="$(openssl rand -hex 18)" RUN_MYSQL_CONCURRENCY=1
        export MYSQL_PASSWORD="$DB_PASSWORD"
        docker network create --internal "$network" >/dev/null
        cleanup() {
            if [ -n "${db_id:-}" ]; then docker rm -fv "$db_id" >/dev/null; fi
            docker network rm "$network" >/dev/null
        }
        trap cleanup EXIT
        trap 'exit 1' INT TERM
        db_id=$(docker run -d --network "$network" --network-alias "$DB_HOST" \
            -e MYSQL_DATABASE="$DB_DATABASE" -e MYSQL_USER="$DB_USERNAME" -e MYSQL_PASSWORD \
            -e MYSQL_RANDOM_ROOT_PASSWORD=yes mysql:8.0)
        attempts=0
        until docker exec "$db_id" sh -c 'MYSQL_PWD=$MYSQL_PASSWORD mysql -h127.0.0.1 -u "$MYSQL_USER" "$MYSQL_DATABASE" -e "SELECT 1"' >/dev/null 2>&1; do
            attempts=$((attempts+1))
            [ "$attempts" -lt 90 ] || { echo 'Disposable MySQL unavailable'; exit 1; }
            sleep 2
        done
        run_php artisan migrate --force
        run_php artisan migrate:rollback --force
        run_php artisan migrate --force
        run_php artisan test tests/Concurrency/OrderConcurrencyTest.php --compact
        ;;
    *) echo 'Usage: sh docker/local/verify.sh regression|acceptance|concurrency' >&2; exit 2 ;;
esac
