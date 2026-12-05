<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeIngredient extends Model
{
    protected $fillable = [
        'recipe_id',
        'food_id',
        'gram_dasar_6_8_bulan',
    ];

    protected function casts(): array
    {
        return [
            'gram_dasar_6_8_bulan' => 'float',
        ];
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(RecipeTemplate::class, 'recipe_id');
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
