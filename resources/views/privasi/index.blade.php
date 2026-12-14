@extends('layouts.app')

@section('title', 'Privasi & Data - SUAP SEHAT')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>Privasi &amp; Data</h1>
        <p>Unduh salinan data kesehatan anak Anda atau hapus profil dan akun kapan saja.</p>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <div class="card">
            <h2>Ekspor Data Per Anak</h2>
            @if($children->isEmpty())
                <p style="color:var(--mu);">Belum ada profil anak yang terdaftar.</p>
            @else
                <div style="display:grid;gap:1rem;margin-top:1rem;">
                    @foreach($children as $child)
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;padding:1rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                            <div>
                                <strong>{{ $child->nama_panggilan }}</strong>
                                <div style="font-size:.85rem;color:var(--mu);">Lahir: {{ $child->tanggal_lahir->format('d/m/Y') }}</div>
                            </div>
                            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                                <a href="{{ route('privasi.ekspor-pdf', $child->id) }}" class="btn sm">Unduh PDF Ringkasan</a>
                                <a href="{{ route('privasi.ekspor-csv', $child->id) }}" class="btn o sm">Unduh CSV Lengkap</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card" style="margin-top:1.5rem;">
            <h2>Hapus Akun &amp; Seluruh Data</h2>
            <p style="font-size:.9rem;color:var(--mu);">
                Tindakan ini akan menghapus akun Anda beserta seluruh profil anak, riwayat pengukuran, status gizi, catatan makan, anggaran, dan pengingat secara permanen.
            </p>
            <form action="{{ route('privasi.hapus-akun') }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus akun beserta seluruh data? Tindakan ini tidak dapat dibatalkan.')" style="max-width:400px;margin-top:1rem;">
                @csrf
                @method('DELETE')
                <label for="pwd_del">Konfirmasi Password</label>
                <input id="pwd_del" type="password" name="password" required>
                <button type="submit" class="btn o sm">Hapus Akun Permanen</button>
            </form>
        </div>
    </div>
</section>
@endsection
