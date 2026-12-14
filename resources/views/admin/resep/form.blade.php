@extends('layouts.app')

@section('title', $resep ? 'Edit Resep MPASI' : 'Tambah Resep MPASI')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>{{ $resep ? 'Edit Resep: '.$resep->nama : 'Tambah Resep MPASI Baru' }}</h1>
        <p>Resep yang baru dibuat atau diubah akan berstatus menunggu validasi sebelum tampil ke orang tua.</p>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @if($errors->any())
            <div class="alert alert-danger" style="margin-bottom:1rem">
                <ul style="margin:0;padding-left:1.2rem">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <form action="{{ $resep ? route('admin.resep.update', $resep) : route('admin.resep.store') }}" method="POST">
                @csrf
                @if($resep)
                    @method('PUT')
                @endif

                <div style="margin-bottom:1rem">
                    <label for="nama"><b>Nama Resep</b></label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $resep?->nama) }}" required maxlength="150" style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1rem">
                    <div>
                        <label for="usia_min_bulan"><b>Usia Minimal (bulan)</b></label>
                        <input type="number" id="usia_min_bulan" name="usia_min_bulan" value="{{ old('usia_min_bulan', $resep?->usia_min_bulan ?? 6) }}" min="6" max="24" required style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                    </div>
                    <div>
                        <label for="tekstur"><b>Tekstur</b></label>
                        <select id="tekstur" name="tekstur" required style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                            @foreach(['lumat' => 'Lumat (6-8 bln)', 'lembik' => 'Lembik / Cincang (9-11 bln)', 'keluarga' => 'Makanan Keluarga (12-23 bln)'] as $val => $label)
                                <option value="{{ $val }}" @selected(old('tekstur', $resep?->tekstur) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="margin-bottom:1rem">
                    <label for="langkah"><b>Langkah Memasak</b></label>
                    <textarea id="langkah" name="langkah" rows="5" required style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">{{ old('langkah', $resep?->langkah) }}</textarea>
                </div>

                <div style="margin-bottom:1rem">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
                        <b>Daftar Bahan</b>
                        <button type="button" id="tambah-bahan" class="btn btn-sec" style="padding:.35rem .75rem;font-size:.85rem">+ Tambah Bahan</button>
                    </div>

                    @php
                        $daftarBahan = old('bahan');
                        if (!is_array($daftarBahan)) {
                            $daftarBahan = $resep
                                ? $resep->ingredients->map(fn ($i) => [
                                    'food_id' => $i->food_id,
                                    'gram' => $i->gram_dasar_6_8_bulan,
                                    'urt' => $i->urt,
                                ])->toArray()
                                : [['food_id' => '', 'gram' => '', 'urt' => '']];
                        }
                    @endphp

                    <div id="wadah-bahan" style="display:flex;flex-direction:column;gap:.6rem">
                        @foreach($daftarBahan as $idx => $b)
                            <div class="baris-bahan" style="display:grid;grid-template-columns:2fr 1fr 1.5fr auto;gap:.5rem;align-items:center">
                                <select name="bahan[{{ $idx }}][food_id]" required style="padding:.5rem;border:1px solid #cbd5e1;border-radius:8px">
                                    <option value="">-- Pilih Bahan --</option>
                                    @foreach($foods as $f)
                                        <option value="{{ $f->id }}" @selected((string)($b['food_id'] ?? '') === (string)$f->id)>{{ $f->nama }}</option>
                                    @endforeach
                                </select>
                                <input type="number" step="0.1" min="0.1" name="bahan[{{ $idx }}][gram]" value="{{ $b['gram'] ?? '' }}" placeholder="Gram" required style="padding:.5rem;border:1px solid #cbd5e1;border-radius:8px">
                                <input type="text" name="bahan[{{ $idx }}][urt]" value="{{ $b['urt'] ?? '' }}" placeholder="URT (mis. 2 sdm)" maxlength="100" style="padding:.5rem;border:1px solid #cbd5e1;border-radius:8px">
                                <button type="button" class="btn hapus-bahan" style="background:#dc2626;padding:.45rem .7rem;font-size:.85rem">Hapus</button>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1.5rem">
                    <button type="submit" class="btn">Simpan Resep</button>
                    <a href="{{ route('admin.resep.index') }}" class="btn btn-sec">Batal</a>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const wadah = document.getElementById('wadah-bahan');
    const btnTambah = document.getElementById('tambah-bahan');
    let index = wadah.querySelectorAll('.baris-bahan').length;

    const templateOptions = `@foreach($foods as $f)<option value="{{ $f->id }}">{{ e($f->nama) }}</option>@endforeach`;

    btnTambah.addEventListener('click', function () {
        const div = document.createElement('div');
        div.className = 'baris-bahan';
        div.style.cssText = 'display:grid;grid-template-columns:2fr 1fr 1.5fr auto;gap:.5rem;align-items:center';
        div.innerHTML = `
            <select name="bahan[${index}][food_id]" required style="padding:.5rem;border:1px solid #cbd5e1;border-radius:8px">
                <option value="">-- Pilih Bahan --</option>
                ${templateOptions}
            </select>
            <input type="number" step="0.1" min="0.1" name="bahan[${index}][gram]" placeholder="Gram" required style="padding:.5rem;border:1px solid #cbd5e1;border-radius:8px">
            <input type="text" name="bahan[${index}][urt]" placeholder="URT (mis. 2 sdm)" maxlength="100" style="padding:.5rem;border:1px solid #cbd5e1;border-radius:8px">
            <button type="button" class="btn hapus-bahan" style="background:#dc2626;padding:.45rem .7rem;font-size:.85rem">Hapus</button>
        `;
        wadah.appendChild(div);
        index++;
    });

    wadah.addEventListener('click', function (e) {
        if (e.target.classList.contains('hapus-bahan')) {
            if (wadah.querySelectorAll('.baris-bahan').length > 1) {
                e.target.closest('.baris-bahan').remove();
            }
        }
    });
});
</script>
@endsection
