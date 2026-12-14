@extends('layouts.app')

@section('title', 'Admin - Validasi Resep MPASI')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>Validasi Resep oleh Ahli Gizi</h1>
        <p>Hanya resep yang dicentang tervalidasi yang akan direkomendasikan pada susunan menu makan orang tua.</p>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <form action="{{ route('admin.validasi.update') }}" method="POST">
            @csrf
            <div class="card">
                <h2>Daftar Template Resep MPASI</h2>
                <table style="margin-top:1rem">
                    <thead>
                        <tr>
                            <th style="width:50px;">Valid</th>
                            <th>Nama Resep</th>
                            <th>Komposisi Bahan</th>
                            <th>Langkah Singkat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recipes as $r)
                            <tr>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="validasi[]" value="{{ $r->id }}" {{ $r->status_validasi ? 'checked' : '' }} style="width:20px;height:20px;margin:0;">
                                </td>
                                <td><b>{{ $r->nama }}</b></td>
                                <td>
                                    @foreach($r->ingredients as $ing)
                                        <span class="tag">{{ $ing->food ? $ing->food->nama : '' }} ({{ $ing->gram_dasar_6_8_bulan }}g)</span>
                                    @endforeach
                                </td>
                                <td style="font-size:.85rem;color:var(--tx)">{{ $r->langkah }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div style="margin-top:1.5rem">
                    <button type="submit" class="btn">Simpan Status Validasi</button>
                </div>
            </div>
        </form>

        <div class="card" style="margin-top:2rem;">
            <h2>Validasi Panduan Keselamatan MPASI</h2>
            <p style="font-size:.88rem;color:var(--mu);margin-bottom:1rem;">
                Orang tua hanya melihat kartu panduan yang sudah berstatus Tervalidasi.
            </p>
            <table>
                <thead>
                    <tr>
                        <th>Judul &amp; Isi</th>
                        <th style="white-space:nowrap;">Usia (bln)</th>
                        <th>Referensi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($panduanList ?? [] as $p)
                        <tr>
                            <td>
                                <strong>{{ $p->judul }}</strong>
                                <div style="font-size:.82rem;color:var(--mu);">{{ $p->isi }}</div>
                            </td>
                            <td>{{ (int) $p->usia_min_bulan }}–{{ (int) $p->usia_maks_bulan }}</td>
                            <td>
                                <span class="tag">{{ $p->referensi_id }}</span>
                                @if($p->perlu_verifikasi)
                                    <span class="tag" style="background:#fef3c7;color:#92400e;">perlu verifikasi</span>
                                @endif
                            </td>
                            <td>
                                <span class="tag {{ $p->status_validasi ? 'h' : '' }}">
                                    {{ $p->status_validasi ? 'Tervalidasi' : 'Belum' }}
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('admin.validasi.panduan', $p->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn sm {{ $p->status_validasi ? 'o' : '' }}">
                                        {{ $p->status_validasi ? 'Batalkan' : 'Validasi' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card" style="margin-top:2rem;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
                <h2 style="margin:0;">Validasi Perpustakaan Materi</h2>
                <a href="{{ route('admin.materi.create') }}" class="btn o sm">+ Buat Materi</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Judul &amp; Kategori</th>
                        <th style="white-space:nowrap;">Usia (bln)</th>
                        <th>Sumber</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($materiList ?? [] as $m)
                        <tr>
                            <td>
                                <strong>{{ $m->judul }}</strong>
                                <div style="font-size:.82rem;color:var(--mu);">{{ $m->kategori }}</div>
                            </td>
                            <td style="white-space:nowrap;">{{ $m->usia_min_bulan }}–{{ $m->usia_maks_bulan ?? 'Semua' }}</td>
                            <td>{{ $m->sumber_nama }} @if($m->referensi_id)({{ $m->referensi_id }})@endif</td>
                            <td>
                                <span class="tag {{ $m->status_validasi ? 'h' : '' }}">
                                    {{ $m->status_validasi ? 'Tervalidasi' : 'Belum' }}
                                </span>
                            </td>
                            <td>
                                <div style="display:flex;gap:.4rem;flex-wrap:nowrap;">
                                    <form action="{{ route('admin.validasi.materi', $m->id) }}" method="POST" style="margin:0;">
                                        @csrf
                                        <button type="submit" class="btn sm {{ $m->status_validasi ? 'o' : '' }}">
                                            {{ $m->status_validasi ? 'Batalkan' : 'Validasi' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.materi.edit', $m->id) }}" class="btn o sm">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

