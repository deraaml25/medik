@extends('layouts.app')

@section('title', 'Admin - Kelola Resep MPASI')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>Kelola Resep MPASI</h1>
        <p>Buat, ubah, atau hapus template resep. Perubahan konten akan mereset status validasi hingga ditinjau ulang.</p>
        <div style="margin-top:1rem;display:flex;gap:.75rem;flex-wrap:wrap">
            <a href="{{ route('admin.resep.create') }}" class="btn">+ Tambah Resep Baru</a>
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
        @if($errors->any())
            <div class="alert alert-danger" style="margin-bottom:1rem">
                <ul style="margin:0;padding-left:1.2rem">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card" style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Nama Resep</th>
                        <th>Usia Min</th>
                        <th>Tekstur</th>
                        <th>Bahan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recipes as $r)
                        <tr>
                            <td><b>{{ $r->nama }}</b></td>
                            <td>{{ $r->usia_min_bulan }} bln</td>
                            <td>{{ ucfirst($r->tekstur) }}</td>
                            <td>
                                @foreach($r->ingredients as $ing)
                                    <span class="tag">{{ $ing->food?->nama ?? '-' }} ({{ $ing->gram_dasar_6_8_bulan }}g)</span>
                                @endforeach
                            </td>
                            <td>
                                @if($r->status_validasi)
                                    <span class="tag" style="background:#dcfce7;color:#166534">Tervalidasi</span>
                                @else
                                    <span class="tag" style="background:#fef9c3;color:#854d0e">Menunggu Validasi</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;gap:.4rem;flex-wrap:nowrap;">
                                    <a href="{{ route('admin.resep.edit', $r) }}" class="btn sm">Edit</a>
                                    <form action="{{ route('admin.resep.destroy', $r) }}" method="POST" onsubmit="return confirm('Hapus resep ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn o sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:1.5rem">Belum ada data resep.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
