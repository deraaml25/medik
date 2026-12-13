<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Food extends Model
{
    protected $table = 'foods';

    protected $fillable = [
        'kode',
        'nama',
        'kelompok_pangan',
        'kelompok_who',
        'bukan_kelompok',
        'mengandung_telur',
        'mengandung_madu',
        'mengandung_kacang_utuh',
        'hewani',
        'alergen',
        'energi',
        'protein',
        'zat_besi',
        'seng',
        'vitamin_a',
        'sumber_data',
    ];

    protected function casts(): array
    {
        return [
            'hewani' => 'boolean',
            'energi' => 'float',
            'protein' => 'float',
            'zat_besi' => 'float',
            'seng' => 'float',
            'vitamin_a' => 'float',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(FoodPrice::class);
    }

    public function latestPrice(): HasOne
    {
        return $this->hasOne(FoodPrice::class)->latestOfMany();
    }
}
