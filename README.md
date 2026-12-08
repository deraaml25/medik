# SUAP SEHAT — Pendukung Keputusan Gizi & Menu MPASI Pangan Lokal

**SUAP SEHAT** adalah aplikasi web berbasis Laravel untuk membantu orang tua memantau tumbuh kembang anak usia 0–24 bulan berdasarkan standar antropometri **WHO Child Growth Standards & Permenkes No. 2 Tahun 2020**, sekaligus menyusun rekomendasi menu MPASI harian dan rencana 7 hari dari pangan lokal sesuai usia, status gizi, alergi, dan anggaran keluarga.

> **Catatan:** SUAP SEHAT adalah sistem pendukung keputusan dan edukasi, bukan pengganti diagnosis medis oleh tenaga kesehatan.

---

## Riwayat Revisi & Pengembangan (Branch `develop` dari `main`)

Branch `develop` dibuat dari `main` (`223cb57`) untuk memperbaiki sejumlah bug fungsional, melengkapi data referensi gizi, membersihkan kode tidak terpakai, serta menyempurnakan tampilan UI/UX dan dukungan *Dark Mode*.

### 1. Perbaikan Bug Fungsional & Keamanan Alur
- **Pesan Status Kuning (`lebih` / `tren`) di Dashboard** ([DashboardController.php](app/Http/Controllers/DashboardController.php), [dashboard.blade.php](resources/views/dashboard.blade.php)): Menyertakan key `'tipe'` pada `$analysis` dan memperbaiki pembacaan array di Blade agar pesan edukasi khusus status kuning tipe berat badan berlebih maupun tren BB tidak naik dapat tampil.
- **Penghapusan Kartu Pengingat Ganda & ID Duplikat** ([dashboard.blade.php](resources/views/dashboard.blade.php)): Menghapus kartu *Pengingat* yang terduplikasi pada halaman Dashboard sekaligus mencegah duplikasi atribut `id="rem_tgl"` dan `id="rem_cat"`.
- **Audit Log Validasi Panduan MPASI** ([AdminDashboardController.php](app/Http/Controllers/Admin/AdminDashboardController.php)): Memperbaiki field penyimpanan audit log pada aksi `validasiPanduan` dari `'ringkasan'` menjadi `'detail'` dan `'waktu'` sesuai skema `audit_logs`.
- **Alasan Rujukan Obesitas** ([NutrisiService.php](app/Services/NutrisiService.php)): Menambahkan keterangan `Obesitas (BB/TB berada di atas +3 SD)` pada `alasanMerah()` agar peringatan rujukan tampil lengkap ketika `level = 'merah'` dipicu oleh `BB/TB > +3 SD`.
- **Penanganan Parameter `rotasi` Negatif** ([RecipeController.php](app/Http/Controllers/RecipeController.php), [RekomendasiMenuService.php](app/Services/RekomendasiMenuService.php)): Membatasi nilai `rotasi >= 0` agar query `?rotasi=-1` tidak memicu error `Undefined array key`.
- **Validasi Relasi `nutritionStatus` pada Halaman Resep** ([MenuHalamanService.php](app/Services/MenuHalamanService.php), [resep/index.blade.php](resources/views/resep/index.blade.php)): Memastikan anak dengan data pengukuran tanpa hasil evaluasi `nutritionStatus` tidak dianggap berstatus `'hijau'` secara diam-diam.
- **Pemicuan Pengingat Otomatis & Hitung Ulang Riwayat** ([ChildController.php](app/Http/Controllers/ChildController.php), [routes/console.php](routes/console.php)): Memicu `ReminderService::hasilkanUntukAnak` secara langsung saat profil anak atau pengukuran disimpan, menghitung ulang `NutritionStatus` historis jika tanggal lahir/jenis kelamin anak berubah, dan menghapus duplikasi jadwal cron di `routes/console.php`.
- **Redirect Halaman Guest untuk Pengguna Terautentikasi** ([AuthController.php](app/Http/Controllers/AuthController.php)): Mengarahkan pengguna yang sudah login keluar dari `/register` dan `/lupa-password` ke dashboard masing-masing.

### 2. Kelengkapan Data Gizi WHO, Algoritma Menu & Pembersihan Kode
- **Pemetaan `kelompok_who` untuk 13 Bahan Pangan** ([FoodSeeder.php](database/seeders/FoodSeeder.php)): Melengkapi klasifikasi 8 kelompok pangan WHO/UNICEF 2021 (MDD) untuk `Tahu`, `Tempe`, `Wortel`, `Bayam`, `Labu kuning`, `Daun kangkung`, `Sawi hijau`, `Brokoli`, `Pepaya`, `Tomat`, `Pisang`, `Alpukat`, dan `Jeruk manis` sehingga `php artisan gizi:periksa-data` lulus tanpa peringatan (`exit code 0`) dan skor keragaman menu/log akurat.
- **Integrasi `PanduanMpasiSeeder` ke `DatabaseSeeder`** ([DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)): Menjamin kartu panduan keselamatan MPASI langsung terisi saat seeding standar dijalankan.
- **Perbaikan Cache & Konsistensi Rencana Menu 7 Hari** ([RekomendasiMenuService.php](app/Services/RekomendasiMenuService.php)):
  - Menyertakan daftar alergi, status ASI, `measurement_id`, dan `tipe` status gizi ke dalam cache key `rencana_mingguan` agar perubahan profil anak langsung memperbarui menu mingguan.
  - Menyamakan pengecekan alergi (*case-insensitive*), menghapus duplikasi pengecekan madu, menyamakan fallback harga, melengkapi key `'label_beli'` pada belanja mingguan agar menampilkan satuan eceran warung, serta memperluas pencarian kandidat harian dari 30 ke 120 kombinasi.
- **Pembersihan *Dead Code***: Menghapus 4 kelas tidak terpakai pada `app/Services/Menu/` (`BelanjaWarungService.php`, `PenyusunMenu.php`, `PolaMakan.php`, `UrtFormatter.php`) sambil mempertahankan `KebijakanMenu.php`.

### 3. Peningkatan UI/UX, Interaktivitas & *Dark Mode*
- **Halaman Auth Interaktif, Ikon Mata & Tombol Kembali** ([app.css](public/css/app.css), [layouts/app.blade.php](resources/views/layouts/app.blade.php), [welcome.blade.php](resources/views/welcome.blade.php), [register.blade.php](resources/views/auth/register.blade.php), [forgot-password.blade.php](resources/views/auth/forgot-password.blade.php), [reset-password.blade.php](resources/views/auth/reset-password.blade.php), [auth-bg.blade.php](resources/views/partials/auth-bg.blade.php), [eye-icon.blade.php](resources/views/partials/eye-icon.blade.php)):
  - Mengganti teks `"Lihat"`/`"Tutup"` pada kolom kata sandi menjadi **ikon SVG mata terbuka/tertutup**.
  - Menambahkan header ringkas + tombol **← Kembali ke Masuk** pada halaman `/register`, `/lupa-password`, dan `/reset-password`, serta tombol kembali kontekstual di seluruh sub-halaman orang tua dan admin.
  - Menambahkan latar belakang interaktif yang simple dan elegan secara konsisten di seluruh halaman — baik guest (`/`, `/register`, `/lupa-password`, `/reset-password`) maupun halaman orang tua (`/dashboard`, `/anak`, `/resep`) melalui [layouts/app.blade.php](resources/views/layouts/app.blade.php) & [auth-bg.blade.php](resources/views/partials/auth-bg.blade.php) (aura gradien bergerak halus, partikel cahaya lembut, *dot-grid* futuristik halus, sorotan kursor lembut mengikuti tema anak `n|g|b`, kartu *frosted glass*, tombol bercahaya saat hover, serta ilustrasi mangkuk & anak interaktif yang tetap menghormati `prefers-reduced-motion`), disertai perbaikan perataan tautan `"Lupa password?"` dan `"Daftar Akun Baru"`.
  - Mengganti logo header dan favicon browser (`public/favicon.svg` & `public/favicon.ico`) dengan ikon mangkuk MPASI, sendok, dan tunas hijau yang mencerminkan **SUAP SEHAT**.
  - Menambahkan indikator syarat kata sandi *real-time* (minimal 10 karakter, huruf & angka, konfirmasi cocok) pada halaman pendaftaran dan atur ulang kata sandi.
  - Memperbaiki kontras border input, gaya `:-webkit-autofill` Chrome, warna tautan, dan warna alert flash pada *Dark Mode*.
- **Navigasi & Pengalaman Pengguna di Dashboard, Data Anak, Resep, dan Admin**:
  - Menambahkan ikon SVG pada seluruh tautan navigasi, badge nama akun aktif, dan pembeda visual tombol **Keluar**.
  - **Dashboard ([dashboard.blade.php](resources/views/dashboard.blade.php)) & Home ([welcome.blade.php](resources/views/welcome.blade.php)):** Tombol cepat `"Ukur Ulang Sekarang"` pada peringatan data lama (`> 45 hari`), detail titik pengukuran interaktif pada grafik WHO (hover/tap/fokus), badge pengingat jatuh tempo (`Terlambat` / `Hari ini`), posisi label legenda kurva WHO dinamis, sinkronisasi pilihan periode anggaran harian/mingguan, serta section **Video Edukasi MPASI & Pertumbuhan Anak** dari kanal resmi **Kementerian Kesehatan RI** (Ayo Sehat Kemenkes RI & Direktorat Kesehatan Keluarga) lengkap dengan pemilih topik interaktif.
  - **Data Anak:** Penanda `"Terbaru"` pada baris riwayat ukur terakhir, penyesuaian default posisi ukur sesuai usia anak, scroll otomatis ke form saat `perlu_verifikasi`, dan pembungkus tabel responsif `.table-scroll`.
  - **Resep MPASI & Belanja Warung:** Menyelaraskan warna flipbook resep dengan tema anak (`n|g|b`) dan *Dark Mode*, menambahkan tombol navigasi buku Prev/Next + indikator halaman + lompatan Hari 1–7, halaman ke-8 ringkasan mingguan agar spread 7 hari simetris, penyimpanan posisi halaman buku saat mencatat porsi, daftar & tombol hapus catatan makan hari ini, sinkronisasi konversi periode anggaran, persistensi checklist belanja di `localStorage`, serta tombol **Salin Daftar Belanja** dan **Reset Centangan**.
  - **Admin:** Kartu statistik yang dapat diklik, badge warna log audit, pencarian & filter bahan pangan beserta preview harga dan tombol reset di `/admin/harga`, serta pencarian, filter status, tombol pilih/kosongkan terlihat, dan tombol simpan atas-bawah di `/admin/validasi`.
- **Bundling Font Lokal & Konfigurasi Deploy** ([app.js](resources/js/app.js), [vite.config.js](vite.config.js), [vercel.json](vercel.json)): Membundel font `Fraunces` dan `Nunito` secara lokal via `@fontsource` (tanpa ketergantungan CDN Google/Bunny Fonts saat build) dan memperbaiki routing statis `{ "handle": "filesystem" }` + `APP_STORAGE=/tmp` pada `vercel.json`.

### 4. Peningkatan Pengujian
- Menambahkan [PerbaikanDevelopTest.php](tests/Feature/PerbaikanDevelopTest.php) untuk menguji seluruh perbaikan inti (`Dashboard` status kuning & kartu pengingat tunggal, `AuditLog` validasi panduan, alasan rujukan obesitas, proteksi `rotasi` negatif, dan invalidasi cache alergi).
- Memperbaiki isolasi transaksi pada [SuapSehatTest.php](tests/Feature/SuapSehatTest.php) (`DatabaseTransactions`), memperbarui [FondasiGiziTest.php](tests/Feature/FondasiGiziTest.php), dan memperbarui fixture [karakterisasi.json](tests/fixtures/karakterisasi.json) sesuai data `kelompok_who` yang telah lengkap.

---

## Cara Menjalankan Proyek Secara Lokal

1. **Instalasi Dependensi & Build Aset**
   ```bash
   composer install
   npm install --ignore-scripts
   npm run build
   ```
2. **Konfigurasi Environment**
   - Salin `.env.example` menjadi `.env`, sesuaikan koneksi database MySQL (`DB_DATABASE=medik`), dan untuk lokal HTTP atur:
     ```env
     APP_ENV=local
     APP_DEBUG=true
     APP_URL=http://127.0.0.1:8000
     SESSION_SECURE_COOKIE=false
     ```
   - Generate key aplikasi:
     ```bash
     php artisan key:generate
     ```
3. **Migrasi & Seeder Database**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
4. **Jalankan Server & Verifikasi**
   ```bash
   php artisan serve
   php artisan gizi:periksa-data
   php artisan test
   ```
   Buka `http://127.0.0.1:8000` di browser.
