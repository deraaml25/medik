@extends('layouts.app')

@section('title', 'Pendaftaran Akun - SUAP SEHAT')

@section('content')
@include('partials.auth-bg')
<section class="auth-scene">
    <div class="wrap auth-card-wrap">
        <a href="{{ route('login') }}" class="back-link">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            Kembali ke Masuk
        </a>
        <form class="card auth-card" method="POST" action="{{ route('register.post') }}">
            @csrf
            <h2>Daftar Akun Orang Tua</h2>
            <p style="color:var(--mu);margin:.25rem 0 1.2rem;font-size:.9rem;">
                Mulai pantau gizi si kecil dengan mudah dan terpercaya.
            </p>

            <label for="name">Nama Lengkap</label>
            <input id="name" name="name" type="text" placeholder="Contoh: Ibu Sari" value="{{ old('name') }}" required>

            <label for="email">Alamat Email</label>
            <input id="email" name="email" type="email" placeholder="nama@email.com" value="{{ old('email') }}" required>

            <label for="password">Kata Sandi</label>
            <div class="pw-wrap">
                <input id="password" name="password" type="password" minlength="10" autocomplete="new-password" required>
                <button type="button" class="pw-toggle" onclick="togglePassword('password', this)" aria-pressed="false" aria-label="Tampilkan kata sandi">
                    @include('partials.eye-icon')
                </button>
            </div>
            <div class="pw-rules" aria-live="polite">
                <span class="pw-rule" id="ruleLen">Minimal 10 karakter</span>
                <span class="pw-rule" id="ruleMix">Huruf &amp; angka</span>
            </div>

            <label for="password_confirmation">Ulangi Kata Sandi</label>
            <div class="pw-wrap">
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button type="button" class="pw-toggle" onclick="togglePassword('password_confirmation', this)" aria-pressed="false" aria-label="Tampilkan konfirmasi kata sandi">
                    @include('partials.eye-icon')
                </button>
            </div>
            <div class="pw-rules" aria-live="polite">
                <span class="pw-rule" id="ruleMatch">Konfirmasi cocok</span>
            </div>

            <div style="margin:1rem 0;">
                <label style="display:flex;gap:.6rem;align-items:flex-start;font-size:.85rem;line-height:1.4;cursor:pointer;">
                    <input type="checkbox" name="persetujuan" value="1" style="width:auto;margin-top:.2rem;flex-shrink:0;" required>
                    <span>Saya menyetujui data antropometri dan tanggal lahir anak digunakan untuk perhitungan status gizi Z-Score WHO dan rekomendasi menu MP-ASI. Saya memahami SUAP SEHAT adalah pendukung keputusan, bukan pengganti diagnosis medis.</span>
                </label>
            </div>

            <button type="submit" class="btn" style="width:100%">Daftar Sekarang</button>

            <p class="auth-footer">
                Sudah punya akun? <a href="{{ route('login') }}" class="auth-link">Masuk di sini</a>
            </p>
        </form>
    </div>
</section>
<script>
    (function () {
        const pw = document.getElementById('password');
        const pwc = document.getElementById('password_confirmation');
        const rLen = document.getElementById('ruleLen');
        const rMix = document.getElementById('ruleMix');
        const rMatch = document.getElementById('ruleMatch');

        function updatePwRules() {
            const val = pw?.value || '';
            const conf = pwc?.value || '';
            rLen?.classList.toggle('ok', val.length >= 10);
            rMix?.classList.toggle('ok', /[A-Za-z]/.test(val) && /\d/.test(val));
            rMatch?.classList.toggle('ok', val.length > 0 && val === conf);
        }

        pw?.addEventListener('input', updatePwRules);
        pwc?.addEventListener('input', updatePwRules);
    })();
</script>
@endsection
