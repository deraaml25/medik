@extends('layouts.app')

@section('title', 'Admin - Pengaturan Harga Pangan')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>Kelola Harga Pangan Lokal</h1>
        <p>Perbarui harga per 100 gram bahan makanan. Perubahan harga akan langsung memengaruhi perhitungan biaya menu MP-ASI orang tua.</p>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <form action="{{ route('admin.harga.update') }}" method="POST">
            @csrf
            <div class="card">
                <h2>Harga Pangan per 100 Gram</h2>
                <div class="grid g3" style="margin-top:1rem">
                    @foreach($foods as $food)
                        <div>
                            <label for="p{{ $food->id }}">
                                {{ $food->nama }}
                                <small style="color:var(--mu)">({{ $food->kelompok_pangan }})</small>
                            </label>
                            <input id="p{{ $food->id }}" name="harga[{{ $food->id }}]" type="number" step="50" min="0" value="{{ $food->latestPrice ? $food->latestPrice->harga_per_100g : 0 }}" required>
                        </div>
                    @endforeach
                </div>
                <div style="margin-top:1.5rem">
                    <button type="submit" class="btn">Simpan Seluruh Perubahan Harga</button>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

