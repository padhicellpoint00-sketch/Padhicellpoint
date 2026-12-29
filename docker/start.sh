#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

PORT_VALUE="${PORT:-10000}"

# Configure Apache to listen on Render's dynamic $PORT
sed -i "s/^Listen .*/Listen ${PORT_VALUE}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT_VALUE}>/" /etc/apache2/sites-available/000-default.conf

# Ensure runtime directories exist
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    database

# Normalize database env vars if hosting user placed postgres URI in DATABASE_URL, DB_DATABASE, or DB_CONNECTION
DB_URL="$(printf '%s' "${DB_URL:-}" | tr -d '[:space:]')"
DATABASE_URL="$(printf '%s' "${DATABASE_URL:-}" | tr -d '[:space:]')"
DB_DATABASE_TRIMMED="$(printf '%s' "${DB_DATABASE:-}" | tr -d '[:space:]')"
DB_CONNECTION_TRIMMED="$(printf '%s' "${DB_CONNECTION:-}" | tr -d '[:space:]')"

if [ -z "${DB_URL}" ] && [ -n "${DATABASE_URL}" ]; then
    DB_URL="${DATABASE_URL}"
fi
if [ -z "${DB_URL}" ] && [[ "${DB_DATABASE_TRIMMED}" == postgres* ]]; then
    DB_URL="${DB_DATABASE_TRIMMED}"
    unset DB_DATABASE
fi
if [[ "${DB_CONNECTION_TRIMMED}" == postgres* ]]; then
    if [ -z "${DB_URL}" ]; then
        DB_URL="${DB_CONNECTION_TRIMMED}"
    fi
    export DB_CONNECTION="pgsql"
fi
export DB_URL

# Auto-detect PostgreSQL when DB_URL is a postgres connection string
if [[ "${DB_URL}" == postgres* ]]; then
    export DB_CONNECTION="pgsql"
    unset DB_DATABASE
    if [[ "${DB_URL}" == *"supabase."* ]] && [ -z "${DB_SSLMODE:-}" ]; then
        export DB_SSLMODE="require"
    fi
fi

# Fail fast with clear guidance if pgsql is configured without DB_URL
if [ "${DB_CONNECTION:-sqlite}" = "pgsql" ] && [ -z "${DB_URL}" ] && [ -z "${DB_HOST:-}" ]; then
    echo "ERROR: DB_CONNECTION=pgsql is set, but DB_URL (Supabase Session Pooler URL) is empty." >&2
    echo "Set DB_URL in Render Dashboard -> Environment to your Supabase Session pooler URI (port 5432)." >&2
    exit 1
fi

# Default SQLite database path when DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    SQLITE_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "${SQLITE_PATH}")"
    touch "${SQLITE_PATH}"
    export DB_DATABASE="${SQLITE_PATH}"
fi

# Force fast local file cache & file sessions when running single-container Render/Docker (eliminates remote Postgres round-trips)
if [ -z "${CACHE_STORE:-}" ] || [ "${CACHE_STORE}" = "database" ]; then
    export CACHE_STORE="file"
fi
if [ -z "${SESSION_DRIVER:-}" ] || [ "${SESSION_DRIVER}" = "database" ]; then
    export SESSION_DRIVER="file"
fi

# Ensure APP_KEY is a valid 32-byte AES-256-CBC key (handles Render generateValue: true keys lacking base64: prefix)
APP_KEY="$(php -r '
    $k = trim((string) getenv("APP_KEY"));
    if ($k === "") {
        echo "base64:" . base64_encode(random_bytes(32));
        exit(0);
    }
    if (str_starts_with($k, "base64:")) {
        $raw = base64_decode(substr($k, 7), true);
        if ($raw !== false && strlen($raw) === 32) {
            echo $k;
            exit(0);
        }
    } elseif (strlen($k) === 32) {
        echo $k;
        exit(0);
    }
    echo "base64:" . base64_encode(hash("sha256", $k, true));
')"
export APP_KEY

# Discover packages and clear old caches before running migrations and checking DB
php artisan package:discover --ansi
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Wait for managed database readiness (handles Postgres cold-provision race) and migrate
for attempt in $(seq 1 15); do
    if php artisan migrate --force; then
        break
    fi
    if [ "${attempt}" -eq 15 ]; then
        echo "Database migration failed after 15 attempts." >&2
        exit 1
    fi
    echo "Waiting for database connection (attempt ${attempt}/15)..."
    sleep 2
done

# Auto-seed initial products, brands, branches, repairs, and admin users on empty DB
TENANT_COUNT=$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo App\Models\Tenant::withoutGlobalScope("tenant")->count();
')

if [ "${TENANT_COUNT:-0}" = "0" ]; then
    php artisan db:seed --force
fi

# Cache config, routes, and views for fast production responses
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database

# Warm storefront & login file caches right after Apache binds so the first visitor sees instant load
(sleep 1 && curl -s "http://127.0.0.1:${PORT_VALUE}/shop" >/dev/null 2>&1 && curl -s "http://127.0.0.1:${PORT_VALUE}/login" >/dev/null 2>&1 || true) &

exec apache2-foreground
