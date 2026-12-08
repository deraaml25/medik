@extends('layouts.app')

@section('title', 'Admin - Ringkasan Agregat')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>Ringkasan Sistem (Admin)</h1>
        <p>Data agregat pemantauan tumbuh kembang anak dan status validasi menu tanpa identitas personal.</p>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <div class="grid g3">
            <div class="card chip">
                <small>Total Anak Terdaftar</small>
                <big>{{ $totalAnak }}</big>
            </div>
            <div class="card chip">
                <small>Sebaran Status (H / K / M)</small>
                <big style="font-size:1.6rem">
                    <span style="color:var(--g)">{{ $sebaranStatus['hijau'] }}</span> /
                    <span style="color:var(--y)">{{ $sebaranStatus['kuning'] }}</span> /
                    <span style="color:var(--r)">{{ $sebaranStatus['merah'] }}</span>
                </big>
            </div>
            <a href="{{ route('admin.validasi') }}" class="card chip" style="text-decoration:none;color:inherit;">
                <small>Resep Tervalidasi</small>
                <big>{{ $resepTervalidasi }} / {{ $totalResep }}</big>
            </a>
        </div>

        <div class="card" style="margin-top:1.5rem">
            <h3>Log Audit Aktivitas Sistem</h3>
            <p style="color:var(--mu);font-size:.88rem">Pencatatan riwayat perubahan harga, validasi resep, dan aksi penting sistem.</p>
            <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Aksi</th>
                        <th>Objek</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditLogs as $log)
                        <tr>
                            <td>{{ $log->waktu->format('d/m/Y H:i') }}</td>
                            <td>{{ $log->user ? $log->user->name : 'Sistem' }}</td>
                            <td><span class="tag {{ str_contains(strtolower($log->aksi), 'validasi') ? 'h' : '' }}">{{ $log->aksi }}</span></td>
                            <td>{{ $log->objek }}</td>
                            <td>{{ $log->detail }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;color:var(--mu)">Belum ada catatan log aktivitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
</section>
@endsection

