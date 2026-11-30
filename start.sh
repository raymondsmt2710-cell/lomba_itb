#!/usr/bin/env bash
# ============================================================
#  FlameGuard — one-click start (Linux / macOS)
#
#  1. Starts MySQL if it is not already running
#  2. Sets up the database on first run
#  3. Starts the PHP development server
#
#  Edit MYSQL_START below if your MySQL is managed differently.
# ============================================================

set -euo pipefail
cd "$(dirname "$0")"

PORT="${PORT:-8080}"

echo
echo " FlameGuard"
echo " =========="
echo

# 1. MySQL -----------------------------------------------------
echo " [1/3] Checking MySQL..."
if ! command -v mysql >/dev/null 2>&1; then
    echo "        mysql client not found. Install MySQL/MariaDB and try again."
fi

if mysqladmin ping --silent 2>/dev/null; then
    echo "        MySQL already running."
else
    echo "        Starting MySQL..."
    # Try the common service managers, ignore if none work.
    (sudo systemctl start mysql 2>/dev/null \
        || sudo systemctl start mariadb 2>/dev/null \
        || sudo service mysql start 2>/dev/null \
        || brew services start mysql 2>/dev/null) || true
    sleep 3
fi

# 2. Database --------------------------------------------------
echo " [2/3] Checking database..."
if ! php database/install.php --quiet; then
    echo
    echo "        Database setup failed. Run this to see details:"
    echo "            php database/install.php"
    echo
    exit 1
fi

# 3. PHP server ------------------------------------------------
echo " [3/3] Starting the web server on http://localhost:${PORT}"
echo
echo " Press Ctrl+C to stop."
echo

# Open the browser if a launcher exists, but don't fail if not.
(sleep 1 && (xdg-open "http://localhost:${PORT}" 2>/dev/null || open "http://localhost:${PORT}" 2>/dev/null)) &

exec php -S "localhost:${PORT}" router.php
