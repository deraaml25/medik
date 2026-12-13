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

    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class, 'recipe_id');
    }
}
