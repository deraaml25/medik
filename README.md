# SUAP SEHAT

Aplikasi pendamping pemantauan gizi dan rekomendasi MP-ASI pangan lokal untuk anak usia 0–24 bulan (berbasis standar WHO Child Growth Standards & AKG/Kemenkes).

> **Catatan**: SUAP SEHAT adalah aplikasi pendukung keputusan, bukan alat diagnosis medis.

## Fitur Utama
- **Pemantauan Pertumbuhan WHO**: perhitungan Z-score BB/U, TB/U, dan BB/TB dengan koreksi posisi ukur WHO (0,7 cm) serta grafik pertumbuhan.
- **Status Gizi 3 Level**: hijau, kuning (dengan tipe `kurang`, `lebih`, `tren`), dan merah (Mode Rujukan ke tenaga kesehatan).
- **Rekomendasi Menu & Buku Resep**: menu harian dan rencana 7 hari sesuai usia, status gizi, pantangan alergi, dan anggaran (per hari / per minggu), lengkap dengan daftar belanja warung.
- **Catatan Makan Harian & Pengingat**: pencatatan porsi, skor keragaman pangan (MDD 8 kelompok WHO), catatan reaksi, serta pengingat timbang, ukur ulang, dan vitamin A.

## Instalasi Lokal
1. Salin `.env.example` menjadi `.env`, lalu sesuaikan koneksi database dan jalankan:
   ```bash
   composer install
   npm install && npm run build
   php artisan key:generate
   php artisan migrate --seed
   ```
2. Di lingkungan produksi, pastikan `APP_DEBUG=false` dan `APP_ENV=production`.
3. Jalankan server lokal (`php artisan serve`) atau buka melalui Laragon (`http://medik.test`).

## Menjalankan Pengujian & Formatter
```bash
php artisan test --compact
vendor/bin/pint --dirty
```

## Scheduler & Queue Worker
- Jalankan scheduler harian untuk pengingat (`gizi:buat-pengingat` di `routes/console.php`):
  ```bash
  php artisan schedule:work
  ```
- Jalankan queue worker bila menggunakan antrean database:
  ```bash
  php artisan queue:work
  ```
- **Catatan Deploy Vercel**: konfigurasi `vercel.json` menggunakan `SESSION_DRIVER=cookie` dan `CACHE_STORE=array` (serverless). Lingkungan tersebut tidak cocok untuk menjalankan cron/scheduler dan notifikasi terjadwal; gunakan VPS, Laravel Cloud, atau Railway untuk fitur scheduler/queue penuh.
