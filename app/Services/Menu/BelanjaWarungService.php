<?php

namespace App\Services\Menu;

class BelanjaWarungService
{
    /**
     * Susun daftar belanja warung dengan satuan utuh eceran.
     *
     * @param  array<int, array<string, mixed>>  $menuHarian
     * @return array{items: array<int, array<string, mixed>>, total_belanja_warung: float}
     */
    public function susun(array $menuHarian): array
    {
        $akumulasi = [];
        foreach ($menuHarian as $menu) {
            foreach ($menu['bahan'] ?? [] as $b) {
                $kode = $b['kode'];
                if (! isset($akumulasi[$kode])) {
                    $akumulasi[$kode] = [
                        'kode' => $kode,
                        'nama' => $b['nama'],
                        'total_gram' => 0.0,
                        'harga_100g' => $b['harga_100g'],
                    ];
                }
                $akumulasi[$kode]['total_gram'] += $b['gram'];
            }
        }

        $items = [];
        $totalBelanja = 0;

        foreach ($akumulasi as $kode => $data) {
            $gram = $data['total_gram'];
            $spec = $this->satuanEceran($kode);
            $stokDapur = (bool) ($spec['stok_dapur'] ?? false);

            $qtyBeli = $stokDapur ? 0 : max(1, (int) ceil($gram / $spec['gram_unit']));
            $gramBeli = $qtyBeli * $spec['gram_unit'];
            $estimasi = $stokDapur ? 0 : round(($gramBeli * $data['harga_100g']) / 100);
            $totalBelanja += $estimasi;

            $items[] = [
                'kode' => $kode,
                'nama' => $data['nama'],
                'total_gram' => round($gram),
                'stok_dapur' => $stokDapur,
                'label_beli' => $stokDapur ? 'Stok dapur (ambil secukupnya)' : ($qtyBeli.' '.$spec['label_unit']),
                'estimasi_harga' => $estimasi,
            ];
        }

        return [
            'items' => $items,
            'total_belanja_warung' => $totalBelanja,
        ];
    }

    /**
     * @return array{gram_unit: int, label_unit: string, stok_dapur?: bool}
     */
    private function satuanEceran(string $kode): array
    {
        $map = [
            'BRS' => ['gram_unit' => 500, 'label_unit' => 'kantong kecil beras (±500 g)', 'stok_dapur' => true],
            'BRM' => ['gram_unit' => 500, 'label_unit' => 'kantong beras merah (±500 g)', 'stok_dapur' => true],
            'MYK' => ['gram_unit' => 250, 'label_unit' => 'botol/kemasan kecil minyak (±250 ml)', 'stok_dapur' => true],
            'MTG' => ['gram_unit' => 200, 'label_unit' => 'bungkus/cup mentega (±200 g)', 'stok_dapur' => true],
            'TLR' => ['gram_unit' => 55, 'label_unit' => 'butir telur ayam (±55 g)'],
            'PYH' => ['gram_unit' => 100, 'label_unit' => 'pak kecil telur puyuh (±10 butir)'],
            'IKL' => ['gram_unit' => 150, 'label_unit' => 'ekor ikan lele (±150 g)'],
            'IKK' => ['gram_unit' => 150, 'label_unit' => 'ekor ikan kembung (±150 g)'],
            'IKM' => ['gram_unit' => 150, 'label_unit' => 'ekor ikan mujair (±150 g)'],
            'IKT' => ['gram_unit' => 100, 'label_unit' => 'potong ikan tenggiri (±100 g)'],
            'AYM' => ['gram_unit' => 100, 'label_unit' => 'potong daging ayam (±100 g)'],
            'HTI' => ['gram_unit' => 50, 'label_unit' => 'pasang hati ayam (±50 g)'],
            'HTS' => ['gram_unit' => 100, 'label_unit' => 'potong hati sapi (±100 g)'],
            'SAP' => ['gram_unit' => 100, 'label_unit' => 'kemasan/potong daging sapi (±100 g)'],
            'UDG' => ['gram_unit' => 100, 'label_unit' => 'bungkus udang segar (±100 g)'],
            'THU' => ['gram_unit' => 50, 'label_unit' => 'buah tahu putih/kuning (±50 g)'],
            'TMP' => ['gram_unit' => 100, 'label_unit' => 'papan kecil tempe (±100 g)'],
            'BYM' => ['gram_unit' => 100, 'label_unit' => 'ikat bayam (±100 g)'],
            'KNG' => ['gram_unit' => 100, 'label_unit' => 'ikat kangkung (±100 g)'],
            'SWI' => ['gram_unit' => 100, 'label_unit' => 'ikat sawi hijau (±100 g)'],
            'WRT' => ['gram_unit' => 75, 'label_unit' => 'buah wortel (±75 g)'],
            'LBU' => ['gram_unit' => 150, 'label_unit' => 'potong labu kuning (±150 g)'],
            'BRK' => ['gram_unit' => 150, 'label_unit' => 'kuntum brokoli (±150 g)'],
            'TMT' => ['gram_unit' => 60, 'label_unit' => 'buah tomat (±60 g)'],
            'KTG' => ['gram_unit' => 120, 'label_unit' => 'buah kentang (±120 g)'],
            'UBI' => ['gram_unit' => 150, 'label_unit' => 'buah ubi jalar (±150 g)'],
            'SKG' => ['gram_unit' => 200, 'label_unit' => 'potong singkong (±200 g)'],
            'PSG' => ['gram_unit' => 120, 'label_unit' => 'buah pisang (±120 g)'],
            'APK' => ['gram_unit' => 200, 'label_unit' => 'buah alpukat (±200 g)'],
            'JRK' => ['gram_unit' => 100, 'label_unit' => 'buah jeruk manis (±100 g)'],
            'PPY' => ['gram_unit' => 200, 'label_unit' => 'potong pepaya (±200 g)'],
            'SSU' => ['gram_unit' => 200, 'label_unit' => 'kotak kecil susu UHT plain (±200 g)'],
            'KJU' => ['gram_unit' => 60, 'label_unit' => 'batang kecil keju cheddar (±60 g)'],
        ];

        return $map[$kode] ?? ['gram_unit' => 100, 'label_unit' => 'kemasan (±100 g)'];
    }
}
