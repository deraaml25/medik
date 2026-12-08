@extends('layouts.app')

@section('title', 'Atur Ulang Kata Sandi - SUAP SEHAT')

@section('content')
<section class="hero">
    <div class="wrap" style="grid-template-columns:1fr;max-width:540px;">
        <form class="card" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <h2>Atur Ulang Kata Sandi</h2>
            <p style="color:var(--mu);margin:.2rem 0 1.2rem;font-size:.9rem;">
                Buat kata sandi baru untuk akun Anda.
            </p>

            <label for="email">Alamat Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>

            <label for="password">Kata Sandi Baru</label>
            <div class="pw-wrap">
                <input id="password" name="password" type="password" minlength="10" required>
                <button type="button" class="pw-toggle" onclick="togglePassword('password', this)" aria-pressed="false" aria-label="Tampilkan atau sembunyikan kata sandi baru">Lihat</button>
            </div>
            <small style="display:block;color:var(--mu);margin:-.4rem 0 .8rem;font-size:.82rem;">
                Minimal 10 karakter dan harus mengandung huruf serta angka.
            </small>

            <label for="password_confirmation">Ulangi Kata Sandi Baru</label>
            <div class="pw-wrap">
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="10" required>
                <button type="button" class="pw-toggle" onclick="togglePassword('password_confirmation', this)" aria-pressed="false" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi baru">Lihat</button>
            </div>

            <button type="submit" class="btn" style="width:100%">Simpan Kata Sandi Baru</button>
        </form>
    </div>
</section>
@endsection
