#!/usr/bin/env bash
# Jalankan di server dari root proyek: bash deploy/deploy.sh
set -euo pipefail
cd "$(dirname "$0")/.."

php artisan down --retry=10 || true

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction

# Build frontend (membaca VITE_* dari .env)
npm ci
npm run build

php artisan migrate --force
php artisan storage:link || true
php artisan optimize:clear
php artisan optimize

# Reverb adalah proses panjang: restart agar memuat kode baru (Supervisor menyalakannya lagi).
php artisan reverb:restart || true

php artisan up

echo
echo "Audit produksi:"
php artisan broseven:audit || true