#!/usr/bin/env bash
set -euo pipefail

cd /var/www/synbarra.com
branch=$(git branch --show-current)
changes=$(git status --porcelain)
if [[ $branch != main || -n $changes ]]; then
    echo 'Deploy dibatalkan: gunakan branch main dengan working tree bersih.' >&2
    exit 1
fi
for command in php composer node npm systemctl curl; do
    command -v "$command" >/dev/null || { echo "Tidak ditemukan: $command" >&2; exit 1; }
done
[[ -f .env && ! -e public/hot ]] || { echo 'Periksa .env dan pastikan public/hot tidak ada.' >&2; exit 1; }
systemctl is-active --quiet php8.5-fpm
git fetch origin main
git merge-base --is-ancestor HEAD origin/main || { echo 'Branch VPS tidak bisa fast-forward.' >&2; exit 1; }
target=$(git rev-parse origin/main)
if [[ -n ${1:-} && $target != "$1" ]]; then
    echo 'Commit main berubah. Periksa ulang sebelum deploy.' >&2
    exit 1
fi
echo "Deploy $(git rev-parse --short HEAD) ke $target"
php artisan down --retry=60
trap 'echo "Deploy gagal. Periksa error dan status maintenance sebelum membuka situs." >&2' ERR
git merge --ff-only "$target"
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --include=dev
npm run build
test -s public/build/manifest.json
php artisan config:clear
php artisan migrate --force
php artisan optimize
systemctl reload php8.5-fpm
php artisan up
curl --fail --silent --show-error --max-time 15 https://synbarra.com/up >/dev/null
git log -1 --oneline
echo 'Deploy selesai. Endpoint /up merespons.'