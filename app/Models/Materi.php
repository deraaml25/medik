<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Materi extends Model
{
    protected $table = 'materi';

    protected $fillable = [
        'judul',
        'slug',
        'ringkasan',
        'isi',
        'kategori',
        'usia_min_bulan',
        'usia_maks_bulan',
        'sumber_nama',
        'sumber_url',
        'referensi_id',
        'status_validasi',
        'divalidasi_oleh',
        'divalidasi_pada',
        'dipublikasikan_pada',
    ];

    protected function casts(): array
    {
        return [
            'usia_min_bulan' => 'integer',
            'usia_maks_bulan' => 'integer',
            'status_validasi' => 'boolean',
            'divalidasi_pada' => 'datetime',
            'dipublikasikan_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $materi): void {
            $kontenBerubah = $materi->isDirty(['judul', 'ringkasan', 'isi', 'kategori', 'usia_min_bulan', 'usia_maks_bulan']);
            if ($kontenBerubah && ! $materi->isDirty('status_validasi') && $materi->getOriginal('status_validasi')) {
                $materi->status_validasi = false;
                $materi->divalidasi_oleh = null;
                $materi->divalidasi_pada = null;
            }
        });
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'divalidasi_oleh');
    }

    public function renderMarkdown(): string
    {
        return Str::markdown((string) $this->isi, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function estimasiWaktuBaca(): int
    {
        $kata = str_word_count(strip_tags((string) $this->isi));

        return max(1, (int) ceil($kata / 180));
    }
}
