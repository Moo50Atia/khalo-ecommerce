#!/bin/sh
set -eu
cd "$(dirname "$0")/../.."
if [ ! -e .env.docker ]; then
    umask 077
    set -C
    {
        echo "KHALO_KEY=base64:$(openssl rand -base64 32)"
        echo "KHALO_DB_PASSWORD=$(openssl rand -hex 20)"
        for role in CUSTOMER SECOND ADMIN OWNER; do
            echo "E2E_${role}_PASSWORD=$(openssl rand -hex 14)"
        done
    } > .env.docker
fi
if [ "${1:-}" = "--image" ]; then
    exec docker compose --env-file .env.docker up -d --no-build --wait --wait-timeout 180
fi
docker compose --env-file .env.docker up -d --build --wait --wait-timeout 180
