@extends('layouts.app')

@section('title', 'Materi Tersimpan - SUAP SEHAT')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <a href="{{ route('materi.index') }}" class="btn o sm" style="justify-self:start;margin-bottom:.75rem;">&larr; Kembali ke Materi</a>
        <h1>Materi Tersimpan</h1>
        <p>Daftar bacaan yang disimpan untuk {{ $child?->nama_panggilan ?? 'anak aktif' }}.</p>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @if($tersimpanList->isEmpty())
            <div class="card">
                <h3>Belum Ada Materi Tersimpan</h3>
                <p style="color:var(--mu);">Simpan materi dari <a href="{{ route('materi.index') }}">Perpustakaan Materi</a>.</p>
            </div>
        @else
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
                @foreach($tersimpanList as $item)
                    <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;">
                        <div>
                            <span class="tag">{{ $item->materi->kategori }}</span>
                            <h3 style="margin:.4rem 0;">{{ $item->materi->judul }}</h3>
                        </div>
                        <div style="display:flex;gap:.5rem;margin-top:1rem;">
                            <a href="{{ route('materi.show', $item->materi->slug) }}" class="btn sm">Baca</a>
                            <form action="{{ route('materi.hapus-simpan', $item->materi_id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn o sm">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <p class="foot" style="padding:1rem 0;">
            Informasi umum, bukan pengganti konsultasi dengan tenaga kesehatan.
        </p>
    </div>
</section>
@endsection
