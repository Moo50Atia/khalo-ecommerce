#!/bin/sh
# Separate local functional audit. Preserve the private environment and named volumes.
set -eu
cd "$(dirname "$0")/../.."
env_file="${KHALO_AUDIT_ENV:-${XDG_CONFIG_HOME:-$HOME/.config}/khalo-customer-audit/env}"
if [ ! -e "$env_file" ]; then
    umask 077
    mkdir -p "$(dirname "$env_file")"
    set -C
    {
        echo "KHALO_KEY=base64:$(openssl rand -base64 32)"
        echo "KHALO_DB_PASSWORD=$(openssl rand -hex 20)"
        for role in CUSTOMER SECOND ADMIN OWNER; do
            echo "E2E_${role}_PASSWORD=$(openssl rand -hex 14)"
        done
    } > "$env_file"
    set +C
fi
docker compose --env-file "$env_file" -f docker/audit/compose.yaml up -d --build --wait --wait-timeout 180
