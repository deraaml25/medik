@extends('layouts.app')

@section('title', 'Atur Ulang Kata Sandi - SUAP SEHAT')

@section('content')
@include('partials.auth-bg')
<section class="auth-scene">
    <div class="wrap auth-card-wrap">
        <a href="{{ route('login') }}" class="back-link">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            Kembali ke Masuk
        </a>
        <form class="card auth-card" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <h2>Atur Ulang Kata Sandi</h2>
            <p style="color:var(--mu);margin:.25rem 0 1.2rem;font-size:.9rem;">
                Buat kata sandi baru untuk akun Anda.
            </p>

            <label for="email">Alamat Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>

            <label for="password">Kata Sandi Baru</label>
            <div class="pw-wrap">
                <input id="password" name="password" type="password" minlength="10" autocomplete="new-password" required>
                <button type="button" class="pw-toggle" onclick="togglePassword('password', this)" aria-pressed="false" aria-label="Tampilkan kata sandi baru">
                    @include('partials.eye-icon')
                </button>
            </div>
            <div class="pw-rules" aria-live="polite">
                <span class="pw-rule" id="ruleLen">Minimal 10 karakter</span>
                <span class="pw-rule" id="ruleMix">Huruf &amp; angka</span>
            </div>

            <label for="password_confirmation">Ulangi Kata Sandi Baru</label>
            <div class="pw-wrap">
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="10" autocomplete="new-password" required>
                <button type="button" class="pw-toggle" onclick="togglePassword('password_confirmation', this)" aria-pressed="false" aria-label="Tampilkan konfirmasi kata sandi baru">
                    @include('partials.eye-icon')
                </button>
            </div>
            <div class="pw-rules" aria-live="polite">
                <span class="pw-rule" id="ruleMatch">Konfirmasi cocok</span>
            </div>

            <button type="submit" class="btn" style="width:100%">Simpan Kata Sandi Baru</button>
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
