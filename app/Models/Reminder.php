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

    /**
     * Ambil pengingat (child, jenis, tanggal) atau buat bila belum ada.
     * Pakai whereDate: SQLite menyimpan kolom date sebagai 'Y-m-d H:i:s', jadi firstOrCreate
     * dengan string 'Y-m-d' tidak menemukan baris lama lalu melanggar unique.
     */
    public static function pastikanAda(int $childId, string $jenis, string $tanggal, string $catatan): self
    {
        return static::query()
            ->where('child_id', $childId)
            ->where('jenis', $jenis)
            ->whereDate('jatuh_tempo', $tanggal)
            ->first()
            ?? static::create([
                'child_id' => $childId,
                'jenis' => $jenis,
                'jatuh_tempo' => $tanggal,
                'catatan' => $catatan,
            ]);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }
}
