<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recommendation extends Model
{
    protected $fillable = [
        'child_id',
        'tanggal',
        'menu',
        'total_biaya',
        'ringkasan_gizi',
        'versi_aturan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'menu' => 'array',
            'ringkasan_gizi' => 'array',
            'total_biaya' => 'integer',
        ];
    }

    /**
     * Simpan menu yang ditampilkan hari ini; tampilan berikutnya di hari yang sama menimpa baris itu.
     * Pakai whereDate: SQLite menyimpan kolom date sebagai 'Y-m-d H:i:s' (lihat Reminder::pastikanAda).
     *
     * @param  array<string, mixed>  $dataResep  hasil RekomendasiMenuService::susunMenu
     */
    public static function simpanTampilan(Child $child, string $tanggal, array $dataResep, string $versiAturan): self
    {
        $rekomendasi = static::query()
            ->where('child_id', $child->id)
            ->whereDate('tanggal', $tanggal)
            ->first() ?? new static(['child_id' => $child->id, 'tanggal' => $tanggal]);

        $rekomendasi->fill([
            'menu' => array_map(fn (array $m) => [
                'recipe_id' => $m['id'],
                'nama' => $m['nama'],
                'biaya' => $m['biaya'],
                'hewani' => $m['hewani'],
                'bahan' => array_map(fn (array $b) => ['kode' => $b['kode'], 'gram' => $b['gram']], $m['bahan'] ?? []),
            ], $dataResep['menu']),
            'total_biaya' => (int) round($dataResep['total_biaya']),
            'ringkasan_gizi' => ($dataResep['gizi'] ?? []) + ['syarat_gizi_terpenuhi' => $dataResep['syarat_gizi_terpenuhi'] ?? null],
            'versi_aturan' => $versiAturan,
        ])->save();

        return $rekomendasi;
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }
}
