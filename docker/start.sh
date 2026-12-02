#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Konfigurasi Apache agar mendengarkan port dinamis dari Render
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Pastikan direktori storage & cache tersedia dan dapat ditulis oleh Apache (www-data)
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Buat symlink public/storage -> storage/app/public
rm -rf public/storage
php artisan storage:link

# Jalankan migrasi database jika ada yang belum termigrasi
php artisan migrate --force

# Optimasi cache konfigurasi, route, dan view untuk production
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
