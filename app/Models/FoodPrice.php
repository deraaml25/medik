<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodPrice extends Model
{
    protected $fillable = [
        'food_id',
        'wilayah',
        'harga_per_100g',
        'tanggal_pembaruan',
        'sumber',
    ];

    protected function casts(): array
    {
        return [
            'harga_per_100g' => 'float',
            'tanggal_pembaruan' => 'date',
        ];
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
