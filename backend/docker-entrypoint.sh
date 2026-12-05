#!/bin/sh
set -e

echo "Menunggu koneksi database MySQL..."

# Tes koneksi saja (tanpa memformat apa pun), memakai PDO dan environment yang sama dengan aplikasi
cek_db() {
    php -r '
    try {
        new PDO(
            "mysql:host=" . getenv("DB_HOST") . ";port=" . getenv("DB_PORT") . ";dbname=" . getenv("DB_DATABASE"),
            getenv("DB_USERNAME"),
            getenv("DB_PASSWORD")
        );
    } catch (Throwable $e) {
        fwrite(STDERR, get_class($e) . ": " . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    '
}

MAX_ATTEMPTS=30
ATTEMPT=1

until cek_db > /dev/null 2>&1; do
    if [ "$ATTEMPT" -ge "$MAX_ATTEMPTS" ]; then
        echo "ERROR: Database tidak dapat dihubungi."
        cek_db
        exit 1
    fi

    echo "Database belum tersedia. Percobaan $ATTEMPT/$MAX_ATTEMPTS..."
    ATTEMPT=$((ATTEMPT + 1))
    sleep 2
done

echo "Database berhasil terhubung."

echo "Menjalankan migration..."
php artisan migrate --force

if [ "$RUN_SEEDER" = "true" ]; then
    echo "Menjalankan seeder..."
    php artisan db:seed --force
fi

echo "Menjalankan FrankenPHP..."
exec "$@"