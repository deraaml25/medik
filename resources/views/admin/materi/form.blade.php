@extends('layouts.app')

@section('title', $materi ? 'Edit Materi Edukasi' : 'Tambah Materi Edukasi')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>{{ $materi ? 'Edit Materi: '.$materi->judul : 'Tambah Materi Edukasi Baru' }}</h1>
        <p>Gunakan format Markdown untuk isi materi. Materi baru atau yang diubah berstatus menunggu validasi.</p>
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
            <form action="{{ $materi ? route('admin.materi.update', $materi) : route('admin.materi.store') }}" method="POST">
                @csrf
                @if($materi)
                    @method('PUT')
                @endif

                <div style="margin-bottom:1rem">
                    <label for="judul"><b>Judul Materi</b></label>
                    <input type="text" id="judul" name="judul" value="{{ old('judul', $materi?->judul) }}" required maxlength="180" style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:1rem">
                    <div>
                        <label for="kategori"><b>Kategori</b></label>
                        <select id="kategori" name="kategori" required style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                            @foreach(config('gizi.kategori_materi', []) as $kat)
                                <option value="{{ $kat }}" @selected(old('kategori', $materi?->kategori) === $kat)>{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="usia_min_bulan"><b>Usia Min (bulan)</b></label>
                        <input type="number" id="usia_min_bulan" name="usia_min_bulan" value="{{ old('usia_min_bulan', $materi?->usia_min_bulan ?? 0) }}" min="0" max="24" required style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                    </div>
                    <div>
                        <label for="usia_maks_bulan"><b>Usia Maks (bulan, opsional)</b></label>
                        <input type="number" id="usia_maks_bulan" name="usia_maks_bulan" value="{{ old('usia_maks_bulan', $materi?->usia_maks_bulan) }}" min="0" max="60" style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                    </div>
                </div>

                <div style="margin-bottom:1rem">
                    <label for="ringkasan"><b>Ringkasan Singkat</b></label>
                    <textarea id="ringkasan" name="ringkasan" rows="2" required maxlength="500" style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">{{ old('ringkasan', $materi?->ringkasan) }}</textarea>
                </div>

                <div style="margin-bottom:1rem">
                    <label for="isi"><b>Isi Materi (Markdown)</b></label>
                    <textarea id="isi" name="isi" rows="8" required style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem;font-family:monospace">{{ old('isi', $materi?->isi) }}</textarea>
                </div>

                @if($materi)
                    <div style="margin-bottom:1rem;padding:1rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px">
                        <div style="font-size:.85rem;color:#64748b;margin-bottom:.5rem"><b>Pratinjau Aman (Tersimpan):</b></div>
                        <div>{!! $materi->renderMarkdown() !!}</div>
                    </div>
                @endif

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:1rem">
                    <div>
                        <label for="sumber_nama"><b>Nama Sumber</b></label>
                        <input type="text" id="sumber_nama" name="sumber_nama" value="{{ old('sumber_nama', $materi?->sumber_nama) }}" required maxlength="150" style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                    </div>
                    <div>
                        <label for="sumber_url"><b>URL Sumber (opsional)</b></label>
                        <input type="url" id="sumber_url" name="sumber_url" value="{{ old('sumber_url', $materi?->sumber_url) }}" maxlength="255" style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                    </div>
                    <div>
                        <label for="referensi_id"><b>ID Referensi (mis. R3)</b></label>
                        <input type="text" id="referensi_id" name="referensi_id" value="{{ old('referensi_id', $materi?->referensi_id) }}" maxlength="30" style="width:100%;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem">
                    </div>
                </div>

                <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1.5rem">
                    <button type="submit" class="btn">Simpan Materi</button>
                    <a href="{{ route('admin.materi.index') }}" class="btn btn-sec">Batal</a>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
