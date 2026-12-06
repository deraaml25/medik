<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NutritionStatus extends Model
{
    protected $fillable = [
        'measurement_id',
        'z_bbu',
        'z_tbu',
        'z_bbtb',
        'kategori',
        'level',
        'tipe',
        'perlu_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'z_bbu' => 'float',
            'z_tbu' => 'float',
            'z_bbtb' => 'float',
            'tipe' => 'array',
            'perlu_verifikasi' => 'boolean',
        ];
    }

    public function measurement(): BelongsTo
    {
        return $this->belongsTo(Measurement::class);
    }
}
