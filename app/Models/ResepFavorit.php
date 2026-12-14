<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResepFavorit extends Model
{
    protected $table = 'resep_favorit';

    protected $fillable = [
        'child_id',
        'recipe_id',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(RecipeTemplate::class, 'recipe_id');
    }
}
