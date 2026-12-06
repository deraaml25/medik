<?php

return [
    // R3, R4: pangan hewani harian untuk kondisi hijau
    'hijau' => [
        'minimal_hewani' => 1, // R3, R4
        'fokus' => 'Menu seimbang harian',
        'hindari' => ['gula_garam_tambahan'], // R5
    ],

    // HEURISTIK: prioritas protein hewani untuk tipe kurang/tren
    'kuning_kurang_tren' => [
        'minimal_hewani' => 2, // HEURISTIK
        'fokus' => 'Kejar tumbuh dengan protein hewani',
        'hindari' => ['gula_garam_tambahan'], // R5
    ],

    // Tipe lebih: tetap 1 hewani, tanpa 'kejar tumbuh'
    'kuning_lebih' => [
        'minimal_hewani' => 1, // R3, R4
        'fokus' => 'Gizi seimbang tanpa gula tambahan',
        'hindari' => ['gula_tambahan', 'lemak_berlebih'], // R3, R5
    ],

    // Mode rujukan untuk level merah
    'merah' => [
        'minimal_hewani' => 2, // HEURISTIK
        'fokus' => 'Rujukan tenaga kesehatan',
        'hindari' => ['gula_garam_tambahan'],
    ],
];
