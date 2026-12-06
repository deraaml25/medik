# Referensi Gizi & Kesehatan SUAP SEHAT

Daftar referensi resmi yang digunakan dalam aplikasi. Setiap angka atau aturan gizi di kode wajib merujuk ke ID di bawah ini.

| ID | Judul | URL | Tanggal Akses | Status | Dipakai di Kode (File & Konstanta) | Status Verifikasi | Penanggung Jawab |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| R1 | AKG 2019 (Permenkes No. 28 Tahun 2019) — kebutuhan total per hari | - | 2026-12-05 | Sekunder (perlu verifikasi ke PDF primer) | `config/gizi.php` (`akg`, `natrium_mg`), `App\Support\Gizi::akgUntuk` | Belum | Ahli Gizi / Tim Produk |
| R2 | WHO/UNICEF 2021 — 8 Kelompok Pangan & Keragaman Minimum (MDD) | - | 2026-12-05 | Primer | `config/gizi.php` (`kelompok_who`), `App\Support\Gizi::kelompokLabel`, `database/seeders/FoodSeeder.php` (`kelompok_who`) | Belum | Ahli Gizi / Tim Produk |
| R3 | WHO 2023 — Guideline for complementary feeding of infants and young children | - | 2026-12-05 | Primer | Pedoman umum pemilihan menu (hewani harian, buah/sayur, tanpa gula/garam/lemak trans) | Belum | Ahli Gizi |
| R4 | Kemenkes (Juknis 2024) — 4 Syarat MPASI & Keragaman | - | 2026-12-05 | Primer | Pedoman umum MPASI | Belum | Ahli Gizi |
| R5 | Kemenkes — MPASI tanpa gula, garam, penyedap, pewarna; batas garam < 1 g/hari | - | 2026-12-05 | Primer | `config/gizi.php` (`natrium_mg.batas_garam_tambahan_g_per_hari`) | Belum | Ahli Gizi |
| R6 | Energi dari makanan pendamping (di luar ASI): 6–8, 9–11, 12–23 bulan | - | 2026-12-05 | Sekunder (verifikasi ke dokumen WHO/PAHO) | `config/gizi.php` (`target_energi_mpasi`), `App\Support\Gizi::targetEnergiMpasi` | Belum | Ahli Gizi |
| R7 | Vitamin A (Kemenkes) — kapsul biru 100.000 IU & merah 200.000 IU | - | 2026-12-05 | Primer | `config/gizi.php` (`vitamin_a`) | Belum | Ahli Gizi |
| R8 | IDAI — Keamanan telur matang, usia mulai MPASI 6 bulan, ASI < 6 bulan | - | 2026-12-05 | Sekunder | Pedoman resep & pesan `< 6` bulan | Belum | Ahli Gizi |
| R9 | Frekuensi makan, porsi, dan tekstur MPASI 6–23 bulan | - | 2026-12-05 | Sekunder | `config/gizi.php` (`frekuensi_porsi_tekstur`) | Belum | Ahli Gizi |
| R10 | Alergen dan keselamatan makan (pengenalan alergen, kacang utuh, madu < 12 bln) | - | 2026-12-05 | Sekunder (wajib validasi) | Filter alergen & edukasi keselamatan | Belum | Ahli Gizi |

## Privasi & Pengelolaan Data Anak

- Tabel `food_logs` menyimpan catatan makan harian dan reaksi anak (terhubung ke `children` dengan `cascadeOnDelete`).
- Tabel `food_logs` wajib disertakan dalam fitur ekspor data dan penghapusan data pengguna/anak pada fase privasi berikutnya.
- Tabel `reminders` menyimpan jadwal pengingat anak (terhubung ke `children` dengan `cascadeOnDelete`) dan wajib disertakan dalam fitur ekspor serta penghapusan data pada fase privasi.
