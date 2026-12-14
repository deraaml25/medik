<?php

return [
    // R2: WHO/UNICEF 2021 — 8 kelompok pangan untuk keragaman minimum (MDD)
    'kelompok_who' => [
        'asi' => 'ASI',
        'pokok_umbi' => 'Biji-bijian, akar, umbi, dan plantain',
        'kacang_biji' => 'Kacang-kacangan, polong, dan biji',
        'susu_olahan' => 'Susu dan olahan (susu, yoghurt, keju, formula)',
        'daging_ikan' => 'Daging, ikan, unggas, dan jeroan',
        'telur' => 'Telur',
        'buah_sayur_vit_a' => 'Buah dan sayur kaya vitamin A',
        'buah_sayur_lain' => 'Buah dan sayur lainnya',
    ],

    // R6: Energi dari makanan pendamping (di luar ASI), kkal/hari
    'target_energi_mpasi' => [
        ['min_bulan' => 6, 'max_bulan' => 8, 'kkal' => 200],
        ['min_bulan' => 9, 'max_bulan' => 11, 'kkal' => 300],
        ['min_bulan' => 12, 'max_bulan' => 23, 'kkal' => 550],
    ],

    // R1: AKG 2019 (Permenkes 28/2019), kebutuhan TOTAL per hari (ASI ikut menyumbang)
    'akg' => [
        '6_11_bulan' => [
            'energi_kkal' => 800,
            'protein_g' => 15,
            'zat_besi_mg' => 11,
            'seng_mg' => 3,
            'vitamin_a_mcg' => 400, // R1 // TODO-AHLI-GIZI: verifikasi ke PDF AKG 2019
            'natrium_mg' => 370,
        ],
        '1_3_tahun' => [
            'energi_kkal' => 1350,
            'protein_g' => 20,
            'zat_besi_mg' => 7,
            'seng_mg' => 3,
            'vitamin_a_mcg' => 400, // R1 // TODO-AHLI-GIZI: verifikasi ke PDF AKG 2019
            'natrium_mg' => 800,
        ],
    ],

    // R9: Frekuensi makan, porsi, dan tekstur MPASI
    'frekuensi_porsi_tekstur' => [
        '6_8_bulan' => [
            'frekuensi' => '2-3 kali makan + 1-2 selingan',
            'porsi' => 'Mulai 2-3 sendok makan sampai 1/2 mangkuk 250 ml',
            'tekstur' => 'Lumat',
        ],
        '9_11_bulan' => [
            'frekuensi' => '3-4 kali makan + 1-2 selingan',
            'porsi' => '1/2 mangkuk 250 ml',
            'tekstur' => 'Cincang halus lalu kasar dan finger food',
        ],
        '12_23_bulan' => [
            'frekuensi' => '3-4 kali makan + 1-2 selingan',
            'porsi' => '3/4 sampai 1 mangkuk 250 ml',
            'tekstur' => 'Makanan keluarga dipotong kecil',
        ],
    ],

    // R7: Vitamin A (Kemenkes), diberikan di Posyandu/Puskesmas
    'vitamin_a' => [
        '6_11_bulan' => [
            'kapsul' => 'biru',
            'dosis_iu' => 100000,
            'jadwal' => 'Sekali dalam setahun (Februari ATAU Agustus)',
        ],
        '12_59_bulan' => [
            'kapsul' => 'merah',
            'dosis_iu' => 200000,
            'jadwal' => 'Februari DAN Agustus',
        ],
    ],

    // R1 / R5: Batas natrium total (R1) & tanpa gula/garam tambahan (R5: garam < 1 g/hari untuk 6-23 bulan)
    'natrium_mg' => [
        '6_11_bulan_akg' => 370, // R1
        '12_36_bulan_akg' => 800, // R1
        'batas_garam_tambahan_g_per_hari' => 1, // R5
    ],

    // HEURISTIK: Nilai pertimbangan teknis (BUKAN dari referensi)
    'heuristik' => [
        'energi_persen_min' => 80, // HEURISTIK // TODO-AHLI-GIZI
        'energi_persen_max' => 130, // HEURISTIK // TODO-AHLI-GIZI
        'maks_anak_per_akun' => 5, // HEURISTIK: batas wajar jumlah anak per akun
    ],

    // R2: Minimum Dietary Diversity (MDD) WHO/UNICEF 2021: >= 5 dari 8 kelompok pangan
    'mdd_min_kelompok' => 5,

    // Aturan klasifikasi status gizi (dapat disesuaikan setelah review ahli gizi)
    'status' => [
        'obesitas_merah' => true, // TODO-AHLI-GIZI: apakah BB/TB > +3 masuk level merah
        'tren_jadi_kuning' => true, // TODO-AHLI-GIZI: apakah bb_tidak_naik langsung memicu level kuning
        'batas_kuning_lebih' => 2.0, // TODO-AHLI-GIZI: ambang BB/TB > +2 sampai +3 masuk tipe 'lebih'
    ],

    'kategori_materi' => [
        'ASI',
        'MPASI',
        'Keamanan Makan',
        'Tumbuh Kembang',
        'Imunisasi',
        'Tidur',
        'Tumbuh Gigi',
        'Anak Susah Makan',
    ],
];
