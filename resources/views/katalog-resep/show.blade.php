@extends('layouts.app')

@section('title', $resep->nama.' - Katalog Resep SUAP SEHAT')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>{{ $resep->nama }}</h1>
        <p>Tekstur: {{ ucfirst($resep->tekstur ?? 'lumat') }} &middot; Usia minimal: {{ $resep->usia_min_bulan }} bulan</p>
        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:.65rem;margin-top:.85rem;">
            <a href="{{ route('katalog-resep.index') }}" class="btn o sm">Kembali ke Katalog</a>
            @if($child)
                <form action="{{ route('resep-favorit.store', $resep->id) }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn sm">Simpan ke Favorit</button>
                </form>
            @endif
        </div>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @if(!empty($alergen_cocok))
            <div class="card" style="margin-bottom:1rem;border-left:5px solid var(--r);background:#fef2f2;">
                <strong>Peringatan Alergen Anak:</strong> Resep ini mengandung bahan terkait alergi anak ({{ implode(', ', $alergen_cocok) }}).
            </div>
        @endif

        @if($belum_sesuai_usia)
            <div class="card" style="margin-bottom:1rem;border-left:5px solid var(--y);background:#fffbeb;">
                <strong>Catatan Usia:</strong> Resep ini disarankan untuk usia minimal {{ $resep->usia_min_bulan }} bulan (belum sesuai usia anak saat ini).
            </div>
        @endif

        @if($peringatan_madu)
            <div class="card" style="margin-bottom:1rem;border-left:5px solid var(--r);background:#fef2f2;">
                <strong>Catatan Keselamatan (R10):</strong> Madu tidak dianjurkan untuk anak di bawah 12 bulan.
            </div>
        @endif

        <div class="grid g2">
            <div class="card">
                <h2>Bahan &amp; Takaran</h2>
                <ul class="book-ing-list">
                    @foreach($bahan as $b)
                        <li>
                            <div>
                                <strong>{{ $b['nama'] }}</strong>: {{ $b['gram'] }} gram
                                <span class="book-ing-urt">Takaran dapur: {{ $b['urt'] }}</span>
                            </div>
                            <small style="color:var(--mu);white-space:nowrap;">
                                {{ $b['biaya'] !== null ? 'Rp ' . number_format($b['biaya'], 0, ',', '.') : 'Harga belum tersedia' }}
                            </small>
                        </li>
                    @endforeach
                </ul>
                <p style="margin-top:1rem;font-weight:700;">
                    Perkiraan Biaya Porsi: Rp {{ number_format($total_biaya, 0, ',', '.') }}
                </p>
            </div>

            <div class="card">
                <h2>Cara Mengolah &amp; Perkiraan Gizi</h2>
                <p style="white-space:pre-line;">{{ $resep->langkah }}</p>

                <div style="margin-top:1rem;padding:.75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:.88rem;">
                    <strong>Perkiraan Gizi per Porsi:</strong>
                    <div>Energi: {{ number_format($gizi['energi'], 0, ',', '.') }} kkal &middot; Protein: {{ $gizi['protein'] }} g &middot; Zat Besi: {{ $gizi['zat_besi'] }} mg &middot; Seng: {{ $gizi['seng'] }} mg</div>
                    @if(!empty($kelompok_who))
                        <div style="margin-top:.35rem;color:var(--mu);">
                            Kelompok WHO: {{ implode(', ', array_map(fn ($k) => \App\Support\Gizi::kelompokLabel($k), $kelompok_who)) }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <p class="foot" style="padding:1rem 0;">
            Informasi umum, bukan pengganti konsultasi dengan tenaga kesehatan.
        </p>
    </div>
</section>
@endsection
