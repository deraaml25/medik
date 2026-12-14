@extends('layouts.app')

@section('title', 'Resep Tersimpan - SUAP SEHAT')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>Resep Tersimpan</h1>
        <p>Daftar resep favorit untuk {{ $child?->nama_panggilan ?? 'anak aktif' }}.</p>
        <div style="margin-top:.65rem;">
            <a href="{{ route('katalog-resep.index') }}" class="btn o sm">Kembali ke Katalog</a>
        </div>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @if($favoritList->isEmpty())
            <div class="card">
                <h3>Belum Ada Resep Tersimpan</h3>
                <p style="color:var(--mu);">Simpan resep favorit dari <a href="{{ route('katalog-resep.index') }}">Katalog Resep</a>.</p>
            </div>
        @else
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;">
                @foreach($favoritList as $fav)
                    <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;">
                        <div>
                            <span class="tag">{{ ucfirst($fav->recipe->tekstur ?? 'lumat') }}</span>
                            <h3 style="margin:.4rem 0;">{{ $fav->recipe->nama }}</h3>
                        </div>
                        <div style="display:flex;gap:.5rem;margin-top:1rem;">
                            <a href="{{ route('katalog-resep.show', $fav->recipe_id) }}" class="btn sm">Lihat Detail</a>
                            <form action="{{ route('resep-favorit.destroy', $fav->recipe_id) }}" method="POST">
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
