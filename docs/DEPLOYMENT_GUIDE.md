# Synbarra — deploy manual ke VPS

Push ke `main` tidak memicu GitHub Actions. `workflow_dispatch` tetap tersedia, tetapi memakai kuota. Jangan jalankan bersamaan dengan deploy SSH. Skrip publik `deploy.php` sudah dihapus dari repositori. Perubahan ini baru berlaku di VPS setelah kode ditarik.

## 1. Laptop: commit dan push

```bash
cd /home/hasanarofid/Documents/synbarra/synbarra
git status --short --branch
git diff
git add -p
git diff --cached --stat
git diff --cached --check
git commit -m "Update Synbarra"
git push origin main
git log -1 --oneline
```

Pilih perubahan yang akan dirilis. Untuk file baru, tambahkan secara eksplisit dengan `git add --` diikuti path file sebelum commit. Jangan commit `.env`, kredensial, atau aset hasil build. Catat commit terakhir. Push saja tidak mengubah situs.

## 2. VPS: persiapan

Masuk lewat SSH memakai akun deploy yang punya akses Git, izin tulis proyek, dan izin reload PHP-FPM. Periksa ruang disk, versi dan status. Vite 8 perlu Node.js 20.19+ pada seri 20 atau 22.12+. Pastikan backup database bisa dipulihkan sebelum migrasi.

```bash
cd /var/www/synbarra.com
git status --short --branch
git log -1 --oneline
php -v
composer --version
node -v
npm -v
df -h /var/www/synbarra.com
systemctl is-active php8.5-fpm
```

Jika bukan `main` atau ada file berubah, berhenti dan periksa dulu. Jangan pakai `git reset --hard`. Jika skrip belum ada, ambil **hanya skrip** dari `main` untuk deploy pertama, tanpa mengubah checkout aktif:

```bash
git fetch origin main && target=$(git rev-parse origin/main) && git log -1 --oneline "$target" && git show "$target:scripts/deploy.sh"
```

Setelah memeriksa isi skrip dan commit tujuan, jalankan:

```bash
script=$(git show "$target:scripts/deploy.sh") && bash -c "$script" deploy "$target"
```

## 3. VPS: deploy berikutnya

```bash
cd /var/www/synbarra.com && bash /var/www/synbarra.com/scripts/deploy.sh
```

Skrip memeriksa branch dan working tree, mengambil `origin/main`, mengaktifkan maintenance, melakukan fast-forward, menginstal dependensi, membangun Vite, menjalankan migrasi, memperbarui cache, reload PHP-FPM dan membuka situs. Tidak ada seeding. Jadwal cron tetap berjalan seperti sebelumnya.

## 4. Verifikasi dan pemulihan

```bash
cd /var/www/synbarra.com
git log -1 --oneline
php artisan migrate:status
curl -fsS https://synbarra.com/up -o /dev/null
curl -sS -o /dev/null -w '%{http_code}\n' https://synbarra.com/deploy.php
```

Pastikan commit sesuai, migrasi `Ran`, `/up` berhasil, dan `/deploy.php` tidak lagi tersedia (404/403). Uji halaman admin. Jika gagal sebelum `artisan up`, situs tetap dalam maintenance. Perbaiki penyebab lalu ulangi skrip. Jika pengecekan `/up` gagal, situs sudah dibuka; periksa log Laravel dan PHP-FPM. Jangan rollback database otomatis. Setelah memastikan aplikasi siap, gunakan `php artisan up` bila masih dalam maintenance.