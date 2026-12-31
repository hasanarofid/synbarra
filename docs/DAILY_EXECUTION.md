# Daily Execution — Synbarra

## Aktivasi VPS

1. Deploy kode, jalankan migrasi dan build Vite. Workflow produksi sudah menjalankan kedua langkah tersebut. Periksa `php artisan migrate:status` dan `php artisan schedule:list` dari `/var/www/synbarra.com`.
2. Pastikan Laravel Scheduler berjalan setiap menit. Jika sudah ada cron `schedule:run`, jangan tambah duplikat. Contoh untuk crontab pengguna deploy, sesuaikan lokasi PHP CLI:

```cron
* * * * * cd /var/www/synbarra.com && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

3. Untuk Web Push, gunakan HTTPS dan PHP OpenSSL. Di SSH privat, jalankan `php artisan growth:push-keys` satu kali. Simpan dua baris hasilnya di `/var/www/synbarra.com/.env`. Jangan masukkan kunci privat ke Git, log CI, atau chat. Jalankan `php artisan config:cache`. Jangan regenerasi kunci saat deploy; browser perlu berlangganan ulang jika kunci berubah.
4. Buka `/admin/growth/daily`, pilih hari, jam dan zona waktu. Simpan jadwal. Klik lonceng untuk mengizinkan notifikasi. Satu akun mendukung satu endpoint Web Push; aktivasi perangkat baru mengganti endpoint lama. Tanpa VAPID, pusat notifikasi dan notifikasi tab terbuka tetap tersedia.
5. Klik lonceng lalu **Tes notifikasi**. Tes dijadwalkan untuk menit berikutnya, tanpa mengubah jadwal rutin. Maksimal satu tes per menit per akun. Jika status tetap menunggu lebih dari satu menit, cek proses cron. Tes yang terlambat lebih dari lima menit kedaluwarsa. `accepted` berarti layanan push menerima permintaan, bukan bukti notifikasi terlihat. Ulangi dengan tab tertutup untuk menguji push latar belakang.

## Aturan

- **Android tanpa Firebase:** buka lonceng di Mandala, pilih **Tes notifikasi & suara**, izinkan notifikasi, lalu aktifkan rutinitas dan simpan jadwal. Pengingat lokal memakai waktu perangkat, tidak mengikuti jadwal web, dan tidak membutuhkan koneksi setelah disimpan. Android bisa menunda pengiriman saat hemat baterai. Keluar dari akun membatalkan pengingat. Jika suara tidak terdengar, periksa volume notifikasi, Jangan Ganggu dan kategori **Mandala · Happy Bells**. Android menyimpan pengaturan suara per kategori.
- **Dashboard web:** tombol Tes suara dan pengingat tab aktif memakai `/sounds/happy_bells.wav`. Web Push latar belakang tetap memakai suara sistem. Aktifkan salah satu jadwal jika tidak ingin menerima pengingat ganda.
- **Suara pengingat** disimpan per akun di browser. Klik **Tes suara** untuk mendengar nada tanpa scheduler. Setelah memuat ulang, klik halaman untuk mengizinkan audio. Nada khusus hanya berjalan saat halaman Personal Growth terlihat; Web Push di latar belakang mengikuti suara sistem dan mode Jangan Ganggu. Saat tab aktif, suara sistem Web Push juga bisa terdengar.

- Pengingat default nonaktif. Satu pengingat per jenis per hari lokal, toleransi keterlambatan scheduler 5 menit. Morning Planning dilewati bila rencana sudah berisi tugas. Weekly Review dilewati bila review minggu itu sudah tersimpan.
- Skor = jumlah tugas selesai / jumlah tugas direncanakan. Hari tanpa tugas bernilai 0. Jadwal ulang mempertahankan hari lama sebagai belum selesai dan menggunakan task yang sama pada hari baru. Hanya hari yang sudah lewat dihitung terlewat. Progres goal manual tidak berubah saat check-in.
- Ringkasan mingguan Senin–Minggu memakai waktu lokal. English dihitung per hari dari nilai terbesar antara menit checklist English Mastery, habit English, dan total durasi sesi audio APK (dibulatkan ke bawah per hari). Sesi APK memakai tanggal WIB. Catat sesi terpisah konsisten di satu sumber. Review menyimpan snapshot saat dibuat, sementara catatan dan prioritas bisa diedit.
- Tes: `php artisan test --filter=DailyExecutionTest`. Pengiriman memakai HTTP simulasi; uji perangkat tetap diperlukan.