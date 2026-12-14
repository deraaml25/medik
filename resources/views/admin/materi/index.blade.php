@extends('layouts.app')

@section('title', 'Admin - Kelola Materi Edukasi')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>Kelola Perpustakaan Materi</h1>
        <p>Buat, ubah, atau hapus materi edukasi. Perubahan konten akan mereset status validasi hingga ditinjau ulang.</p>
        <div style="margin-top:1rem;display:flex;gap:.75rem;flex-wrap:wrap">
            <a href="{{ route('admin.materi.create') }}" class="btn">+ Tambah Materi Baru</a>
            <a href="{{ route('admin.validasi') }}" class="btn btn-sec">Ke Halaman Validasi</a>
        </div>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @if(session('success'))
            <div class="alert alert-success" style="margin-bottom:1rem">{{ session('success') }}</div>
        @endif

        <div class="card" style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th style="text-align:center">Kategori</th>
                        <th>Usia</th>
                        <th>Sumber</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($materiList as $m)
                        <tr>
                            <td>
                                <b>{{ $m->judul }}</b>
                                <div style="font-size:.82rem;color:#64748b">{{ \Illuminate\Support\Str::limit($m->ringkasan, 80) }}</div>
                            </td>
                            <td style="text-align:center"><span class="tag">{{ $m->kategori }}</span></td>
                            <td style="white-space:nowrap">{{ $m->usia_min_bulan }}–{{ $m->usia_maks_bulan ?? '24+' }} bln</td>
                            <td>{{ $m->sumber_nama }} {{ $m->referensi_id ? '('.$m->referensi_id.')' : '' }}</td>
                            <td>
                                @if($m->status_validasi)
                                    <span class="tag" style="background:#dcfce7;color:#166534">Tervalidasi</span>
                                @else
                                    <span class="tag" style="background:#fef9c3;color:#854d0e">Menunggu Validasi</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;gap:.4rem;flex-wrap:nowrap;">
                                    <a href="{{ route('admin.materi.edit', $m) }}" class="btn sm">Edit</a>
                                    <form action="{{ route('admin.materi.destroy', $m) }}" method="POST" onsubmit="return confirm('Hapus materi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn o sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:1.5rem">Belum ada data materi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
