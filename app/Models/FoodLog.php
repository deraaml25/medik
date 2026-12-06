<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodLog extends Model
{
    protected $fillable = [
        'child_id',
        'tanggal',
        'waktu_makan',
        'recipe_id',
        'deskripsi_bebas',
        'kelompok_manual',
        'porsi_habis',
        'reaksi',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kelompok_manual' => 'array',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(RecipeTemplate::class, 'recipe_id');
    }
}
