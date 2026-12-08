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
                <div class="filter-bar">
                    <input type="search" id="filterHargaNama" placeholder="Cari nama bahan pangan..." aria-label="Cari nama bahan pangan">
                    <select id="filterHargaKelompok" aria-label="Filter kelompok pangan">
                        <option value="">Semua Kelompok</option>
                        @foreach($foods->pluck('kelompok_pangan')->filter()->unique()->sort() as $klp)
                            <option value="{{ strtolower($klp) }}">{{ $klp }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid g3" id="gridHargaPangan" style="margin-top:1rem">
                    @foreach($foods as $food)
                        <div class="harga-item" data-nama="{{ strtolower($food->nama) }}" data-kelompok="{{ strtolower((string) $food->kelompok_pangan) }}">
                            <label for="p{{ $food->id }}">
                                {{ $food->nama }}
                                <small style="color:var(--mu)">({{ $food->kelompok_pangan }})</small>
                            </label>
                            <input id="p{{ $food->id }}" name="harga[{{ $food->id }}]" type="number" step="50" min="0" value="{{ $food->latestPrice ? $food->latestPrice->harga_per_100g : 0 }}" required>
                            @if($food->latestPrice?->tanggal_pembaruan)
                                <small style="display:block;color:var(--mu);font-size:.75rem;margin:-.55rem 0 .6rem;">
                                    Diperbarui: {{ \Illuminate\Support\Carbon::parse($food->latestPrice->tanggal_pembaruan)->format('d/m/Y') }}
                                </small>
                            @endif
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
<script>
    (function () {
        const searchEl = document.getElementById('filterHargaNama');
        const groupEl = document.getElementById('filterHargaKelompok');
        const items = document.querySelectorAll('#gridHargaPangan .harga-item');
        function applyFilter() {
            const q = (searchEl?.value || '').trim().toLowerCase();
            const g = (groupEl?.value || '').trim().toLowerCase();
            items.forEach((el) => {
                const matchQ = !q || el.dataset.nama.includes(q);
                const matchG = !g || el.dataset.kelompok === g;
                el.style.display = (matchQ && matchG) ? '' : 'none';
            });
        }
        searchEl?.addEventListener('input', applyFilter);
        groupEl?.addEventListener('change', applyFilter);
    })();
</script>
@endsection

