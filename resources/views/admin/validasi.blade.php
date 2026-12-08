@extends('layouts.app')

@section('title', 'Admin - Validasi Resep MPASI')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <div>
            <a href="{{ route('admin.dashboard') }}" class="back-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                Kembali ke Ringkasan
            </a>
        </div>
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
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
                    <h2>Daftar Template Resep MPASI</h2>
                    <button type="submit" class="btn sm">Simpan Status Validasi</button>
                </div>
                <div class="filter-bar">
                    <input type="search" id="filterResepNama" placeholder="Cari nama resep atau bahan..." aria-label="Cari resep">
                    <select id="filterResepStatus" aria-label="Filter status validasi">
                        <option value="">Semua Status</option>
                        <option value="valid">Tervalidasi</option>
                        <option value="unvalid">Belum Tervalidasi</option>
                    </select>
                    <button type="button" id="btnCheckVisible" class="btn o sm">Centang Terlihat</button>
                    <button type="button" id="btnUncheckVisible" class="btn o sm">Kosongkan Terlihat</button>
                </div>
                <div class="table-scroll">
                <table style="margin-top:1rem" id="tabelValidasiResep">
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
                            <tr data-nama="{{ strtolower($r->nama . ' ' . $r->ingredients->map(fn ($i) => $i->food?->nama)->implode(' ')) }}" data-status="{{ $r->status_validasi ? 'valid' : 'unvalid' }}">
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
                </div>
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
            <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Judul &amp; Isi</th>
                        <th>Usia (bln)</th>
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
                                    <span class="tag" style="background:var(--warn-bg);border:1px solid var(--warn-bd);color:var(--tx);">perlu verifikasi</span>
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
        </div>
    </div>
</section>
<script>
    (function () {
        const searchEl = document.getElementById('filterResepNama');
        const statusEl = document.getElementById('filterResepStatus');
        const rows = document.querySelectorAll('#tabelValidasiResep tbody tr');
        function applyFilter() {
            const q = (searchEl?.value || '').trim().toLowerCase();
            const s = (statusEl?.value || '').trim();
            rows.forEach((tr) => {
                const matchQ = !q || (tr.dataset.nama || '').includes(q);
                const matchS = !s || tr.dataset.status === s;
                tr.style.display = (matchQ && matchS) ? '' : 'none';
            });
        }
        searchEl?.addEventListener('input', applyFilter);
        statusEl?.addEventListener('change', applyFilter);
        document.getElementById('btnCheckVisible')?.addEventListener('click', () => {
            rows.forEach((tr) => {
                if (tr.style.display !== 'none') {
                    const cb = tr.querySelector('input[type="checkbox"]');
                    if (cb) cb.checked = true;
                }
            });
        });
        document.getElementById('btnUncheckVisible')?.addEventListener('click', () => {
            rows.forEach((tr) => {
                if (tr.style.display !== 'none') {
                    const cb = tr.querySelector('input[type="checkbox"]');
                    if (cb) cb.checked = false;
                }
            });
        });
    })();
</script>
@endsection

