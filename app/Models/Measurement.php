<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Measurement extends Model
{
    protected $fillable = [
        'child_id',
        'tanggal',
        'bb',
        'tb',
        'cara_ukur',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'bb' => 'float',
            'tb' => 'float',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function nutritionStatus(): HasOne
    {
        return $this->hasOne(NutritionStatus::class);
    }
}
