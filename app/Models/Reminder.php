<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    protected $fillable = [
        'child_id',
        'jenis',
        'jatuh_tempo',
        'selesai_pada',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jatuh_tempo' => 'date',
            'selesai_pada' => 'datetime',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }
}
