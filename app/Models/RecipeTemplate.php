<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecipeTemplate extends Model
{
    protected $fillable = [
        'nama',
        'langkah',
        'usia_min_bulan',
        'tekstur',
        'status_validasi',
    ];

    protected function casts(): array
    {
        return [
            'status_validasi' => 'boolean',
            'usia_min_bulan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $resep): void {
            $kontenBerubah = $resep->isDirty(['nama', 'langkah', 'usia_min_bulan', 'tekstur']);
            if ($kontenBerubah && ! $resep->isDirty('status_validasi') && $resep->getOriginal('status_validasi')) {
                $resep->status_validasi = false;
            }
        });
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class, 'recipe_id');
    }

    public function favorit(): HasMany
    {
        return $this->hasMany(ResepFavorit::class, 'recipe_id');
    }

    public function foodLogs(): HasMany
    {
        return $this->hasMany(FoodLog::class, 'recipe_id');
    }
}
