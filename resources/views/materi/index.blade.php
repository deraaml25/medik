@extends('layouts.app')

@section('title', 'Perpustakaan Materi - SUAP SEHAT')

@section('content')
<section class="hero" style="padding:1.5rem 0">
    <div class="wrap" style="grid-template-columns:1fr;gap:.5rem;">
        <h1>Perpustakaan Materi</h1>
        <p>Bacaan terkurasi seputar ASI, MP-ASI, keamanan makan, dan tumbuh kembang anak.</p>
        <div style="margin-top:.5rem;">
            <a href="{{ route('materi.tersimpan') }}" class="btn sm">Materi Tersimpan</a>
        </div>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <div class="card" style="margin-bottom:1.5rem;">
            <form action="{{ route('materi.index') }}" method="GET" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.75rem;align-items:end;">
                <div>
                    <label for="mt_q">Cari Materi</label>
                    <input id="mt_q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Judul atau ringkasan" style="margin:0;">
                </div>
                <div>
                    <label for="mt_kat">Kategori</label>
                    <select id="mt_kat" name="kategori" style="margin:0;">
                        <option value="">Semua Kategori</option>
                        @foreach(config('gizi.kategori_materi', []) as $kat)
                            <option value="{{ $kat }}" {{ ($filters['kategori'] ?? '') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;align-items:center;gap:.4rem;">
                    <input id="mt_usia" type="checkbox" name="sesuai_usia" value="1" {{ !empty($filters['sesuai_usia']) ? 'checked' : '' }} style="width:auto;margin:0;">
                    <label for="mt_usia" style="margin:0;font-size:.86rem;">Sesuai usia anak ({{ floor($usiaBulan) }} bln)</label>
                </div>
                <div style="display:flex;gap:.5rem;">
                    <button type="submit" class="btn sm">Filter</button>
                    <a href="{{ route('materi.index') }}" class="btn o sm">Reset</a>
                </div>
            </form>
        </div>

        @if($materiList->isEmpty())
            <div class="card">
                <h3>Materi sedang disiapkan</h3>
                <p style="color:var(--mu);">Belum ada materi tervalidasi yang sesuai dengan filter saat ini.</p>
            </div>
        @else
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:1rem;">
                @foreach($materiList as $m)
                    <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;">
                        <div>
                            <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.4rem;">
                                <span class="tag">{{ $m->kategori }}</span>
                                <span class="tag">{{ $m->estimasiWaktuBaca() }} mnt baca</span>
                            </div>
                            <h3 style="margin:.25rem 0 .4rem;">{{ $m->judul }}</h3>
                            <p style="font-size:.88rem;color:var(--mu);margin:0;">{{ $m->ringkasan }}</p>
                        </div>
                        <div style="display:flex;gap:.4rem;margin-top:1rem;flex-wrap:wrap;">
                            <a href="{{ route('materi.show', $m->slug) }}" class="btn sm">Baca</a>
                            @if($child)
                                <form action="{{ route('materi.simpan', $m->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn o sm">Simpan</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="margin-top:1.5rem;">
                {{ $materiList->links() }}
            </div>
        @endif

        <p class="foot" style="padding:1rem 0;">
            Informasi umum, bukan pengganti konsultasi dengan tenaga kesehatan.
        </p>
    </div>
</section>
@endsection
