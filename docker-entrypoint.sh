#!/usr/bin/env bash
# Container startup: configure Apache, bring up MariaDB, seed DB, serve.
set -euo pipefail

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_NAME:-aurea_estates}"
DB_USER="${DB_USER:-aurea}"
DB_PASS="${DB_PASS:-aurea_secret}"
PORT="${PORT:-80}"

# --- Apache: listen on Render's $PORT ---------------------------------------
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" \
    /etc/apache2/sites-enabled/000-default.conf

# --- MariaDB ------------------------------------------------------------------
ROOT_SQL() { mariadb --protocol=socket -uroot "$@"; }

start_local_db() {
    if [ ! -d /var/lib/mysql/mysql ]; then
        echo "[entrypoint] Initializing MariaDB data directory..."
        mariadb-install-db --user=mysql --datadir=/var/lib/mysql --skip-test-db >/dev/null
    fi
    install -d -o mysql -g mysql /run/mysqld
    mariadbd --user=mysql --datadir=/var/lib/mysql &
    for i in $(seq 1 60); do
        mariadb-admin --protocol=socket -uroot ping >/dev/null 2>&1 && return 0
        sleep 1
    done
    echo "[entrypoint] MariaDB failed to start" >&2
    return 1
}

if [ "$DB_HOST" = "127.0.0.1" ] || [ "$DB_HOST" = "localhost" ]; then
    start_local_db

    ROOT_SQL <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

    TABLES="$(ROOT_SQL -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${DB_NAME}'")"
    if [ "${TABLES:-0}" -eq 0 ]; then
        echo "[entrypoint] Empty database — running installer/seeder..."
        # --force bypasses installed.lock (which stays in place to block browser re-installs).
        # On failure, drop the DB so the next container start reseeds cleanly.
        if ! (cd /var/www/html && php install.php --force); then
            echo "[entrypoint] Seeding failed — dropping '${DB_NAME}' for clean retry." >&2
            ROOT_SQL -e "DROP DATABASE IF EXISTS \`${DB_NAME}\`" || true
            exit 1
        fi
    else
        echo "[entrypoint] Database '${DB_NAME}' already has ${TABLES} tables — skipping seed."
    fi
else
    echo "[entrypoint] DB_HOST='${DB_HOST}' is external — skipping local MariaDB."
fi

# --- Apache (graceful MariaDB shutdown on stop) -------------------------------
apache2-foreground &
APACHE_PID=$!
trap 'kill -TERM "$APACHE_PID" 2>/dev/null; mariadb-admin --protocol=socket -uroot shutdown 2>/dev/null || true' TERM INT
wait "$APACHE_PID"
