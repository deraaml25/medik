<?php

namespace App\Services;

use App\Exceptions\ZScoreTidakDapatDihitung;
use InvalidArgumentException;

class NutrisiService
{
    /**
     * Koreksi posisi ukur panjang/tinggi badan sebesar 0,7 cm berdasarkan WHO Child Growth Standards:
     * - Anak usia < 24 bulan seharusnya diukur berbaring (panjang badan). Jika diukur berdiri, hasilnya cenderung
     *   lebih pendek sekitar 0,7 cm sehingga perlu ditambah 0,7 cm sebelum menghitung Z-score TB/U dan BB/TB.
     * - Anak usia >= 24 bulan seharusnya diukur berdiri (tinggi badan). Jika diukur berbaring, hasilnya cenderung
     *   lebih panjang sekitar 0,7 cm sehingga perlu dikurangi 0,7 cm sebelum menghitung Z-score TB/U dan BB/TB.
     */
    public const KOREKSI_POSISI_UKUR_CM = 0.7;

    public const BATAS_USIA_POSISI_BERBARING_BULAN = 24.0;

    /**
     * Batas nilai Z-score yang masuk akal secara biologis menurut WHO Child Growth Standards.
     * Nilai di luar rentang ini ditandai perlu verifikasi ulang oleh pengguna.
     */
    public const Z_TBU_MIN = -6.0;

    public const Z_TBU_MAX = 6.0;

    public const Z_BBU_MIN = -6.0;

    public const Z_BBU_MAX = 5.0;

    public const Z_BBTB_MIN = -5.0;

    public const Z_BBTB_MAX = 5.0;

    /**
     * Batas maksimal umur data pengukuran terakhir sebelum dianggap kedaluwarsa/basi (hari).
     *
     * // TODO-AHLI-GIZI: Tinjau apakah anak berlevel merah memerlukan ambang data basi yang lebih ketat
     * // (misalnya 14–30 hari) serta apakah menu pendukung sementara perlu dibatasi lebih jauh.
     */
    public const BATAS_DATA_BASI_HARI = 45;

    /**
     * Jarak minimal antar pengukuran berat badan (hari) untuk menilai kondisi "berat badan tidak naik".
     * Pengukuran ulang yang terlalu berdekatan (< 21 hari, mis. kontrol sakit/koreksi) tidak dianggap gagal tumbuh.
     *
     * // TODO-AHLI-GIZI: Validasi ambang batas minimal 21 hari dengan ahli gizi / standar KMS Posyandu bulanan.
     */
    public const JARAK_MINIMAL_CEK_BB_HARI = 21;

    public function __construct(
        protected ZScoreService $zScoreService
    ) {}

    /**
     * Terapkan koreksi posisi ukur 0,7 cm sesuai WHO Child Growth Standards.
     */
    public function koreksiTinggiBadan(float $tb, float $usiaBulan, ?string $caraUkur = null): float
    {
        if ($caraUkur === 'berdiri' && $usiaBulan < self::BATAS_USIA_POSISI_BERBARING_BULAN) {
            return $tb + self::KOREKSI_POSISI_UKUR_CM;
        }

        if ($caraUkur === 'berbaring' && $usiaBulan >= self::BATAS_USIA_POSISI_BERBARING_BULAN) {
            return $tb - self::KOREKSI_POSISI_UKUR_CM;
        }

        return $tb;
    }

    /**
     * Periksa apakah salah satu Z-score berada di luar rentang wajar biologis WHO.
     */
    public function cekNilaiEkstrem(float $zBbu, float $zTbu, float $zBbtb): bool
    {
        return $zTbu < self::Z_TBU_MIN
            || $zTbu > self::Z_TBU_MAX
            || $zBbu < self::Z_BBU_MIN
            || $zBbu > self::Z_BBU_MAX
            || $zBbtb < self::Z_BBTB_MIN
            || $zBbtb > self::Z_BBTB_MAX;
    }

    /**
     * Klasifikasi Indeks TB/U (Tinggi/Panjang Badan menurut Umur) - Permenkes No. 2/2020:
     * z < -3 : Sangat pendek (severely stunted)
     * -3 <= z < -2 : Pendek (stunted)
     * -2 <= z <= +3 : Normal
     * z > +3 : Tinggi
     */
    public function klasifikasiTbu(float $z): string
    {
        if ($z < -3.0) {
            return 'Sangat pendek';
        }
        if ($z < -2.0) {
            return 'Pendek';
        }
        if ($z > 3.0) {
            return 'Tinggi';
        }

        return 'Normal';
    }

    /**
     * Klasifikasi Indeks BB/U (Berat Badan menurut Umur) - Permenkes No. 2/2020:
     * z < -3 : BB sangat kurang (severely underweight)
     * -3 <= z < -2 : BB kurang (underweight)
     * -2 <= z <= +1 : Normal
     * z > +1 : Risiko BB lebih
     */
    public function klasifikasiBbu(float $z): string
    {
        if ($z < -3.0) {
            return 'BB sangat kurang';
        }
        if ($z < -2.0) {
            return 'BB kurang';
        }
        if ($z > 1.0) {
            return 'Risiko BB lebih';
        }

        return 'Normal';
    }

    /**
     * Klasifikasi Indeks BB/TB (Berat Badan menurut Panjang/Tinggi Badan) - Permenkes No. 2/2020:
     * z < -3 : Gizi buruk (severely wasted)
     * -3 <= z < -2 : Gizi kurang (wasted)
     * -2 <= z <= +1 : Gizi baik (normal)
     * +1 < z <= +2 : Berisiko gizi lebih (possible risk of overweight)
     * +2 < z <= +3 : Gizi lebih (overweight)
     * z > +3 : Obesitas (obese)
     */
    public function klasifikasiBbtb(float $z): string
    {
        if ($z < -3.0) {
            return 'Gizi buruk';
        }
        if ($z < -2.0) {
            return 'Gizi kurang';
        }
        if ($z > 3.0) {
            return 'Obesitas';
        }
        if ($z > 2.0) {
            return 'Gizi lebih';
        }
        if ($z > 1.0) {
            return 'Berisiko gizi lebih';
        }

        return 'Gizi baik';
    }

    /**
     * Hitung level akhir peringatan:
     * - Merah: ada z < -3 (gizi buruk / sangat pendek / BB sangat kurang)
     * - Kuning: ada z < -2, atau BB/TB > +2 (gizi lebih/obesitas), atau berat badan tidak naik/turun dibanding sebelumnya
     * - Hijau: kondisi lainnya (gizi baik & pertumbuhan normal)
     */
    /**
     * Tentukan level (hijau/kuning/merah), tipe (kurang|lebih|tren), dan alasan status gizi.
     *
     * @return array{level: string, tipe: array<int, string>, alasan: array<int, string>}
     */
    public function tentukanStatus(float $zBbu, float $zTbu, float $zBbtb, bool $bbTidakNaik = false): array
    {
        $obesitasMerah = (bool) config('gizi.status.obesitas_merah', true); // TODO-AHLI-GIZI
        $trenJadiKuning = (bool) config('gizi.status.tren_jadi_kuning', true); // TODO-AHLI-GIZI
        $batasKuningLebih = (float) config('gizi.status.batas_kuning_lebih', 2.0); // TODO-AHLI-GIZI

        $tipe = [];
        $alasan = [];

        if (($zBbu >= -3.0 && $zBbu < -2.0) || ($zTbu >= -3.0 && $zTbu < -2.0) || ($zBbtb >= -3.0 && $zBbtb < -2.0)) {
            $tipe[] = 'kurang';
            $alasan[] = 'Berat atau panjang/tinggi badan berada di bawah batas normal.';
        }

        if ($zBbtb > $batasKuningLebih && $zBbtb <= 3.0) {
            $tipe[] = 'lebih';
            $alasan[] = 'Berat badan relatif tinggi untuk tinggi badannya.';
        }

        if ($bbTidakNaik) {
            $tipe[] = 'tren';
            $alasan[] = 'Berat badan belum naik dibanding pengukuran sebelumnya.';
        }

        if ($zBbu < -3.0 || $zTbu < -3.0 || $zBbtb < -3.0 || ($obesitasMerah && $zBbtb > 3.0)) {
            $level = 'merah';
            if ($zBbtb > 3.0) {
                $tipe[] = 'lebih';
                $alasan[] = 'Berat badan menurut tinggi badan berada di atas +3 SD.';
            } else {
                $tipe[] = 'kurang';
            }
        } elseif (in_array('kurang', $tipe, true) || in_array('lebih', $tipe, true) || ($trenJadiKuning && in_array('tren', $tipe, true))) {
            $level = 'kuning';
        } else {
            $level = 'hijau';
        }

        return [
            'level' => $level,
            'tipe' => array_values(array_unique($tipe)),
            'alasan' => array_values(array_unique($alasan)),
        ];
    }

    public function tentukanLevel(float $zBbu, float $zTbu, float $zBbtb, bool $bbTidakNaik = false): string
    {
        return $this->tentukanStatus($zBbu, $zTbu, $zBbtb, $bbTidakNaik)['level'];
    }

    /**
     * Kembalikan daftar alasan pemicu level merah berdasarkan klasifikasi standar Permenkes No. 2/2020.
     * Menggunakan klasifikasi yang sudah ada tanpa menduplikasi ambang batas Z-score.
     *
     * @return array<int, string>
     */
    public function alasanMerah(float $zBbu, float $zTbu, float $zBbtb): array
    {
        $alasan = [];

        if ($this->klasifikasiBbtb($zBbtb) === 'Gizi buruk') {
            $alasan[] = 'Gizi buruk (BB/TB sangat rendah)';
        } elseif ($this->klasifikasiBbtb($zBbtb) === 'Obesitas') {
            $alasan[] = 'Obesitas (BB/TB berada di atas +3 SD)';
        }

        if ($this->klasifikasiTbu($zTbu) === 'Sangat pendek') {
            $alasan[] = 'Sangat pendek (TB/U sangat rendah)';
        }

        if ($this->klasifikasiBbu($zBbu) === 'BB sangat kurang') {
            $alasan[] = 'Berat badan sangat kurang (BB/U sangat rendah)';
        }

        return $alasan;
    }

    /**
     * Analisis lengkap dari pengukuran anak.
     * Tidak pernah mengembalikan z-score 0.0 secara diam-diam apabila referensi LMS tidak ditemukan
     * atau input tidak valid; mengembalikan ['dapat_dihitung' => false, 'alasan' => ...] jika gagal.
     */
    public function analisisPengukuran(
        string $tanggalLahir,
        string $jenisKelamin,
        string $tanggalUkur,
        float $bb,
        float $tb,
        ?float $bbSebelumnya = null,
        ?string $caraUkur = null,
        ?string $tanggalSebelumnya = null
    ): array {
        try {
            $usiaBulan = $this->zScoreService->hitungUsiaBulan($tanggalLahir, $tanggalUkur);
            $tbTerkoreksi = $this->koreksiTinggiBadan($tb, $usiaBulan, $caraUkur);

            // 1. BB/U
            $lmsBbu = $this->zScoreService->getLmsRow('wfa', $jenisKelamin, $usiaBulan);
            if (! $lmsBbu) {
                throw new ZScoreTidakDapatDihitung('Data referensi WHO untuk BB/U tidak tersedia atau usia berada di luar rentang tabel.');
            }
            $zBbu = $this->zScoreService->hitungZScore(
                $bb, $lmsBbu->L, $lmsBbu->M, $lmsBbu->S, true,
                $lmsBbu->sd2, $lmsBbu->sd3, $lmsBbu->sd2neg, $lmsBbu->sd3neg
            );

            // 2. TB/U (memakai TB terkoreksi posisi ukur)
            $lmsTbu = $this->zScoreService->getLmsRow('lhfa', $jenisKelamin, $usiaBulan);
            if (! $lmsTbu) {
                throw new ZScoreTidakDapatDihitung('Data referensi WHO untuk TB/U tidak tersedia atau usia berada di luar rentang tabel.');
            }
            $zTbu = $this->zScoreService->hitungZScore(
                $tbTerkoreksi, $lmsTbu->L, $lmsTbu->M, $lmsTbu->S, false
            );

            // 3. BB/TB (memakai TB terkoreksi posisi ukur)
            $lmsBbtb = $this->zScoreService->getLmsRow('wfl', $jenisKelamin, $tbTerkoreksi);
            if (! $lmsBbtb) {
                throw new ZScoreTidakDapatDihitung('Data referensi WHO untuk BB/TB tidak tersedia atau panjang/tinggi badan berada di luar rentang tabel.');
            }
            $zBbtb = $this->zScoreService->hitungZScore(
                $bb, $lmsBbtb->L, $lmsBbtb->M, $lmsBbtb->S, true,
                $lmsBbtb->sd2, $lmsBbtb->sd3, $lmsBbtb->sd2neg, $lmsBbtb->sd3neg
            );
        } catch (ZScoreTidakDapatDihitung|InvalidArgumentException $e) {
            return [
                'dapat_dihitung' => false,
                'alasan' => $e->getMessage(),
            ];
        }

        $katBbu = $this->klasifikasiBbu($zBbu);
        $katTbu = $this->klasifikasiTbu($zTbu);
        $katBbtb = $this->klasifikasiBbtb($zBbtb);

        // Evaluasi "BB tidak naik" hanya berlaku jika ada pengukuran sebelumnya dengan jarak >= JARAK_MINIMAL_CEK_BB_HARI (21 hari)
        // TODO-AHLI-GIZI: Konfirmasi apakah ambang 21 hari sesuai pedoman pemantauan pertumbuhan Kemenkes/KMS.
        $bbTidakNaik = false;
        if ($bbSebelumnya !== null && $tanggalSebelumnya !== null) {
            $jarakHari = (int) floor((strtotime($tanggalUkur) - strtotime($tanggalSebelumnya)) / 86400);
            if ($jarakHari >= self::JARAK_MINIMAL_CEK_BB_HARI && $bb <= $bbSebelumnya) {
                $bbTidakNaik = true;
            }
        }

        $level = $this->tentukanLevel($zBbu, $zTbu, $zBbtb, $bbTidakNaik);
        $perluVerifikasi = $this->cekNilaiEkstrem($zBbu, $zTbu, $zBbtb);

        $kategoriGabungan = "{$katBbtb}, {$katTbu}, {$katBbu}";

        return [
            'dapat_dihitung' => true,
            'alasan' => null,
            'usia_bulan' => $usiaBulan,
            'tb_terkoreksi' => round($tbTerkoreksi, 2),
            'z_bbu' => $zBbu,
            'z_tbu' => $zTbu,
            'z_bbtb' => $zBbtb,
            'kat_bbu' => $katBbu,
            'kat_tbu' => $katTbu,
            'kat_bbtb' => $katBbtb,
            'kategori' => $kategoriGabungan,
            'level' => $level,
            'tipe' => $this->tentukanStatus($zBbu, $zTbu, $zBbtb, $bbTidakNaik)['tipe'],
            'bb_tidak_naik' => $bbTidakNaik,
            'perlu_verifikasi' => $perluVerifikasi,
        ];
    }
}
