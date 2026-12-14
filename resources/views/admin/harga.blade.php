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

        <details class="card" style="margin-top:1.5rem;">
            <summary style="cursor:pointer;font-weight:700;color:var(--d);">+ Tambah Bahan Pangan Baru</summary>
            <form action="{{ route('admin.harga.store') }}" method="POST" style="margin-top:1rem;">
                @csrf
                <div class="grid g3" style="gap:.75rem;">
                    <div>
                        <label for="f_nama">Nama Bahan</label>
                        <input id="f_nama" type="text" name="nama" required maxlength="120" placeholder="Misal: Ikan Salmon">
                    </div>
                    <div>
                        <label for="f_kp">Kelompok Pangan</label>
                        <select id="f_kp" name="kelompok_pangan" required>
                            @foreach(['pokok' => 'Pokok', 'hewani' => 'Hewani', 'nabati' => 'Nabati', 'sayur' => 'Sayur', 'buah' => 'Buah', 'lemak' => 'Lemak'] as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f_who">Kelompok WHO (opsional)</label>
                        <select id="f_who" name="kelompok_who">
                            <option value="">-- Tidak ada / Belum ditentukan --</option>
                            @foreach(config('gizi.kelompok_who', []) as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f_harga">Harga per 100g (Rp)</label>
                        <input id="f_harga" type="number" name="harga_per_100g" min="100" step="50" required placeholder="Misal: 5000">
                    </div>
                    <div>
                        <label for="f_en">Energi (kkal / 100g)</label>
                        <input id="f_en" type="number" step="0.1" min="0" name="energi" value="0" required>
                    </div>
                    <div>
                        <label for="f_pr">Protein (g / 100g)</label>
                        <input id="f_pr" type="number" step="0.1" min="0" name="protein" value="0" required>
                    </div>
                    <div>
                        <label for="f_fe">Zat Besi (mg / 100g)</label>
                        <input id="f_fe" type="number" step="0.1" min="0" name="zat_besi" value="0" required>
                    </div>
                    <div>
                        <label for="f_zn">Seng (mg / 100g)</label>
                        <input id="f_zn" type="number" step="0.1" min="0" name="seng" value="0" required>
                    </div>
                    <div>
                        <label for="f_al">Alergen (opsional)</label>
                        <input id="f_al" type="text" name="alergen" maxlength="60" placeholder="Misal: ikan, telur">
                    </div>
                </div>
                <button type="submit" class="btn sm" style="margin-top:1rem;">Simpan Bahan Baru</button>
            </form>
        </details>
    </div>
</section>
@endsection

