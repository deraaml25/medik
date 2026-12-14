<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Child extends Model
{
    protected $fillable = [
        'user_id',
        'nama_panggilan',
        'tanggal_lahir',
        'jenis_kelamin',
        'alergi',
        'masih_asi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'alergi' => 'array',
            'masih_asi' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class)->orderBy('tanggal', 'asc');
    }

    public function latestMeasurement(): HasOne
    {
        return $this->hasOne(Measurement::class)->latestOfMany('tanggal');
    }

    public function budget(): HasOne
    {
        return $this->hasOne(Budget::class);
    }

    public function foodLogs(): HasMany
    {
        return $this->hasMany(FoodLog::class)->orderByDesc('tanggal');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class)->orderBy('jatuh_tempo');
    }

    public function resepFavorit(): HasMany
    {
        return $this->hasMany(ResepFavorit::class);
    }

    public function materiTersimpan(): HasMany
    {
        return $this->hasMany(MateriTersimpan::class);
    }
}
