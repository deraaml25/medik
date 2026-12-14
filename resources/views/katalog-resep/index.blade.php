@extends('layouts.app')

@section('title', 'Katalog Resep MPASI - SUAP SEHAT')

@section('content')
<section class="hero" style="padding:1.5rem 0">
    <div class="wrap" style="grid-template-columns:1fr;gap:.5rem;">
        <h1 style="margin:0;">Katalog Resep MPASI</h1>
        <p style="margin:0;">Jelajahi resep MP-ASI tervalidasi sesuai usia dan pantangan alergi anak.</p>
        <div style="margin-top:.5rem;">
            <a href="{{ route('resep-favorit.index') }}" class="btn sm">Resep Tersimpan</a>
        </div>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @if(! $bisaMpasi)
            <div class="card">
                <h2>ASI Eksklusif untuk Usia &lt; 6 Bulan</h2>
                <p>Usia {{ $child?->nama_panggilan ?? 'anak' }} saat ini sekitar {{ floor($usiaBulan) }} bulan. Pada usia di bawah 6 bulan, kebutuhan gizi bayi dipenuhi melalui ASI eksklusif tanpa makanan atau minuman tambahan lain (R8).</p>
            </div>
        @else
            <div class="card" style="margin-bottom:1.5rem;">
                <form action="{{ route('katalog-resep.index') }}" method="GET" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem;align-items:end;">
                    <div>
                        <label for="kr_q">Cari Resep / Bahan</label>
                        <input id="kr_q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Misal: lele, bubur" style="margin:0;">
                    </div>
                    <div>
                        <label for="kr_tex">Tekstur</label>
                        <select id="kr_tex" name="tekstur" style="margin:0;">
                            <option value="">Semua Tekstur</option>
                            <option value="lumat" {{ ($filters['tekstur'] ?? '') === 'lumat' ? 'selected' : '' }}>Lumat</option>
                            <option value="lembik" {{ ($filters['tekstur'] ?? '') === 'lembik' ? 'selected' : '' }}>Lembik</option>
                            <option value="keluarga" {{ ($filters['tekstur'] ?? '') === 'keluarga' ? 'selected' : '' }}>Makanan Keluarga</option>
                        </select>
                    </div>
                    <div>
                        <label for="kr_who">Kelompok Pangan WHO</label>
                        <select id="kr_who" name="kelompok_who" style="margin:0;">
                            <option value="">Semua Kelompok</option>
                            @foreach(config('gizi.kelompok_who', []) as $kKey => $kLabel)
                                @if($kKey !== 'asi')
                                    <option value="{{ $kKey }}" {{ ($filters['kelompok_who'] ?? '') === $kKey ? 'selected' : '' }}>{{ $kLabel }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="kr_al">Kecualikan Alergen</label>
                        <select id="kr_al" name="alergen" style="margin:0;">
                            <option value="">Sesuai Profil Anak</option>
                            @foreach(['telur' => 'Telur', 'ikan' => 'Ikan', 'susu' => 'Susu', 'kedelai' => 'Kedelai', 'kacang' => 'Kacang', 'udang' => 'Udang'] as $aKey => $aLabel)
                                <option value="{{ $aKey }}" {{ ($filters['alergen'] ?? '') === $aKey ? 'selected' : '' }}>Tanpa {{ $aLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="display:flex;align-items:center;gap:.4rem;">
                        <input id="kr_all" type="checkbox" name="semua_usia" value="1" {{ !empty($filters['semua_usia']) ? 'checked' : '' }} style="width:auto;margin:0;">
                        <label for="kr_all" style="margin:0;font-size:.86rem;">Tampilkan semua usia</label>
                    </div>
                    <div style="display:flex;gap:.5rem;">
                        <button type="submit" class="btn sm">Cari</button>
                        <a href="{{ route('katalog-resep.index') }}" class="btn o sm">Reset</a>
                    </div>
                </form>
            </div>

            @if($resepList->isEmpty())
                <div class="card">
                    <h3>Resep Tidak Ditemukan</h3>
                    <p style="color:var(--mu);">Coba ubah kata kunci pencarian atau filter tekstur/kelompok pangan Anda.</p>
                </div>
            @else
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
                    @foreach($resepList as $r)
                        <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;">
                            <div>
                                <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.5rem;">
                                    <span class="tag">{{ ucfirst($r->tekstur ?? 'lumat') }}</span>
                                    <span class="tag">{{ $r->usia_min_bulan }}–24 bln</span>
                                    @if($child && $r->usia_min_bulan > $usiaBulan)
                                        <span class="tag" style="background:#fef3c7;color:#92400e;">Belum sesuai usia anak</span>
                                    @endif
                                </div>
                                <h3 style="margin:.25rem 0 .5rem;">{{ $r->nama }}</h3>
                                <p style="font-size:.85rem;color:var(--mu);margin:0;">
                                    Bahan: {{ $r->ingredients->map(fn ($i) => $i->food?->nama)->filter()->implode(', ') }}
                                </p>
                            </div>
                            <div style="margin-top:1rem;display:flex;gap:.4rem;flex-wrap:wrap;">
                                <a href="{{ route('katalog-resep.show', $r->id) }}" class="btn sm">Lihat Detail</a>
                                @if($child)
                                    <form action="{{ route('resep-favorit.store', $r->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn o sm">Simpan</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div style="margin-top:1.5rem;">
                    {{ $resepList->links() }}
                </div>
            @endif
        @endif

        <p class="foot" style="padding:1rem 0;">
            Informasi umum, bukan pengganti konsultasi dengan tenaga kesehatan.
        </p>
    </div>
</section>
@endsection
