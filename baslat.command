#!/bin/zsh
cd "$(dirname "$0")"
PHP_BIN="php"
if [ -x "/Applications/MAMP/bin/php/php8.3.30/bin/php" ]; then
    PHP_BIN="/Applications/MAMP/bin/php/php8.3.30/bin/php"
fi

if [ ! -f ".env" ] && [ -d "/Applications/MAMP" ]; then
    if [ ! -S "/Applications/MAMP/tmp/mysql/mysql.sock" ] && [ -x "/Applications/MAMP/bin/startMysql.sh" ]; then
        /Applications/MAMP/bin/startMysql.sh >/dev/null 2>&1 || true
        sleep 2
    fi
    if [ -S "/Applications/MAMP/tmp/mysql/mysql.sock" ]; then
        export DB_HOST="127.0.0.1"
        export DB_PORT="8889"
        export DB_SOCKET="/Applications/MAMP/tmp/mysql/mysql.sock"
        export DB_USERNAME="root"
        export DB_PASSWORD="root"
    fi
fi

"$PHP_BIN" bin/migrate.php >/dev/null 2>&1 || true
"$PHP_BIN" bin/seed.php >/dev/null 2>&1 || true

echo "Kütüphane Ödünç Sistemi başlatılıyor: http://localhost:8080"
(sleep 1 && open "http://localhost:8080") &
"$PHP_BIN" -S localhost:8080 -t public
