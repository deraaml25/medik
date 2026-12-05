<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    protected $fillable = [
        'child_id',
        'nominal_harian',
        'wilayah',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }
}
