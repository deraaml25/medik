@extends('layouts.app')

@section('title', 'SUAP SEHAT - Keputusan Cerdas MPASI Pangan Lokal')

@section('content')
<section class="hero hero-login">
    <div class="wrap">
        <div>
            <h1 class="hero-title-glow">SUAP SEHAT</h1>
            <p>Pantau tumbuh kembang si kecil dan dapatkan menu MPASI dari pangan lokal yang pas dengan anggaran keluarga.</p>

            {{-- Animasi mangkuk MP-ASI interaktif --}}
            <div class="bowl-wrap" id="heroBowl" title="Klik untuk sapaan hangat">
                <span class="bowl-aura" aria-hidden="true"></span>
                <svg class="bowl" viewBox="0 0 240 200" aria-hidden="true">
                    <g class="steam">
                        <path d="M90 60c-12-14 12-24 0-40"/>
                        <path d="M120 62c-12-14 12-24 0-44"/>
                        <path d="M150 60c-12-14 12-24 0-40"/>
                    </g>
                    <g class="bd">
                        <path d="M30 100a90 85 0 0 0 180 0z" fill="var(--p)"/>
                        <ellipse cx="120" cy="100" rx="90" ry="16" fill="var(--s)"/>
                        <ellipse cx="120" cy="100" rx="80" ry="11" fill="#FFC85C"/>
                        <circle cx="95" cy="98" r="5" fill="#7CC576"/>
                        <circle cx="130" cy="101" r="5" fill="#F58A5B"/>
                        <circle cx="150" cy="97" r="4" fill="#7CC576"/>
                    </g>
                    <g class="spoon">
                        <rect x="196" y="50" width="9" height="95" rx="4" fill="var(--d)"/>
                        <ellipse cx="200" cy="42" rx="15" ry="22" fill="var(--d)"/>
                    </g>
                </svg>
            </div>
        </div>

        {{-- Form Login Samping --}}
        <form class="card auth-card" method="POST" action="{{ route('login.post') }}">
            @csrf
            <h2>Masuk</h2>
            <p style="color:var(--mu);margin:.25rem 0 1rem;font-size:.9rem;">
                Masuk menggunakan akun orang tua atau admin gizi Anda untuk memantau tumbuh kembang anak.
            </p>

            <label for="em">Email</label>
            <input id="em" name="email" type="email" placeholder="nama@email.com" autocomplete="username" value="{{ old('email') }}" required>

            <label for="pw">Kata sandi</label>
            <div class="pw-wrap">
                <input id="pw" name="password" type="password" autocomplete="current-password" required>
                <button type="button" class="pw-toggle" onclick="togglePassword('pw', this)" aria-pressed="false" aria-label="Tampilkan kata sandi">
                    @include('partials.eye-icon')
                </button>
            </div>

            <p style="text-align:right;margin:-.25rem 0 .95rem;font-size:.85rem;">
                <a href="{{ route('password.request') }}" class="auth-link">Lupa password?</a>
            </p>

            <button type="submit" class="btn btn-glow" style="width:100%">Masuk</button>

            <p class="auth-footer">
                Belum punya akun? <a href="{{ route('register') }}" class="auth-link">Daftar Akun Baru</a>
            </p>
        </form>
    </div>
</section>

{{-- Gelombang Pemisah --}}
<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <h2>Satu aplikasi untuk tumbuh kembang si kecil</h2>
        <div class="grid g4" style="margin-top:1.5rem">
            <div class="fb">
                <i>
                    <svg viewBox="0 0 48 48">
                        <circle cx="24" cy="16" r="8"/>
                        <path d="M8 42c2-12 30-12 32 0"/>
                    </svg>
                </i>
                <b>Data anak</b>
                <small>Profil dan riwayat ukur</small>
            </div>
            <div class="fb">
                <i>
                    <svg viewBox="0 0 48 48">
                        <path d="M6 40V8M6 40h36M12 32l10-10 8 6 10-14"/>
                    </svg>
                </i>
                <b>Grafik tumbuh</b>
                <small>Status gizi otomatis WHO</small>
            </div>
            <div class="fb">
                <i>
                    <svg viewBox="0 0 48 48">
                        <path d="M6 24h36a18 16 0 0 1-36 0zM16 14c-3-4 3-6 0-10M28 14c-3-4 3-6 0-10"/>
                    </svg>
                </i>
                <b>Resep MPASI</b>
                <small>Sesuai usia & status gizi</small>
            </div>
            <div class="fb">
                <i>
                    <svg viewBox="0 0 48 48">
                        <circle cx="24" cy="24" r="16"/>
                        <path d="M24 14v20M18 20c0-4 12-4 12 0s-12 2-12 6 12 4 12 0"/>
                    </svg>
                </i>
                <b>Anggaran</b>
                <small>Kamu yang menentukan</small>
            </div>
        </div>
    </div>
</section>

{{-- Gelombang Kedua: Edukasi dan Fakta --}}
<section class="bn b2">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <h2>Kenapa MPASI yang tepat itu penting</h2>
        <div class="grid g3" style="margin-top:1.5rem">
            <div class="card">
                <h3>19,8%</h3>
                <p>balita Indonesia masih mengalami stunting (SSGI 2024).</p>
            </div>
            <div class="card">
                <h3>29,8%</h3>
                <p>stunting pada keluarga dengan pendapatan terbawah, jadi anggaran sangat berpengaruh.</p>
            </div>
            <div class="card">
                <h3>6 bulan</h3>
                <p>usia mulai MPASI sebagai pendamping ASI, dengan tekstur dan porsi yang bertahap.</p>
            </div>
        </div>

        <div style="margin-top:2.5rem;">
            @include('partials.edukasi-video')
        </div>
    </div>
</section>
<script>
    document.getElementById('heroBowl')?.addEventListener('click', () => {
        if (typeof window.toast === 'function') {
            window.toast('Hangat, bergizi, dan pas anggaran untuk si kecil!');
        }
    });
</script>
@endsection
