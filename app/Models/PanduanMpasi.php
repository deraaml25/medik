<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanduanMpasi extends Model
{
    protected $table = 'panduan_mpasi';

    protected $fillable = [
        'kategori',
        'usia_min_bulan',
        'usia_maks_bulan',
        'judul',
        'isi',
        'referensi_id',
        'perlu_verifikasi',
        'status_validasi',
        'divalidasi_oleh',
        'divalidasi_pada',
    ];

    protected function casts(): array
    {
        return [
            'usia_min_bulan' => 'float',
            'usia_maks_bulan' => 'float',
            'perlu_verifikasi' => 'boolean',
            'status_validasi' => 'boolean',
            'divalidasi_pada' => 'datetime',
        ];
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'divalidasi_oleh');
    }
}
