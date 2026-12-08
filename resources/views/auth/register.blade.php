@extends('layouts.app')

@section('title', 'Pendaftaran Akun - SUAP SEHAT')

@section('content')
<section class="hero">
    <div class="wrap" style="grid-template-columns:1fr;max-width:540px;">
        <form class="card" method="POST" action="{{ route('register.post') }}">
            @csrf
            <h2>Daftar Akun Orang Tua</h2>
            <p style="color:var(--mu);margin:.2rem 0 1.2rem;font-size:.9rem;">
                Mulai pantau gizi si kecil dengan mudah dan terpercaya.
            </p>

            <label for="name">Nama Lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required>

            <label for="email">Alamat Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required>

            <label for="password">Kata Sandi</label>
            <div class="pw-wrap">
                <input id="password" name="password" type="password" minlength="10" required>
                <button type="button" class="pw-toggle" onclick="togglePassword('password', this)" aria-pressed="false" aria-label="Tampilkan atau sembunyikan kata sandi">Lihat</button>
            </div>
            <small style="display:block;color:var(--mu);margin:-.4rem 0 .8rem;font-size:.82rem;">
                Minimal 10 karakter dan harus mengandung huruf serta angka.
            </small>

            <label for="password_confirmation">Ulangi Kata Sandi</label>
            <div class="pw-wrap">
                <input id="password_confirmation" name="password_confirmation" type="password" required>
                <button type="button" class="pw-toggle" onclick="togglePassword('password_confirmation', this)" aria-pressed="false" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">Lihat</button>
            </div>

            <div style="margin:1rem 0;">
                <label style="display:flex;gap:.6rem;align-items:flex-start;font-size:.85rem;line-height:1.4;">
                    <input type="checkbox" name="persetujuan" value="1" style="width:auto;margin-top:.2rem;" required>
                    <span>Saya menyetujui data antropometri dan tanggal lahir anak digunakan untuk perhitungan status gizi Z-Score WHO dan rekomendasi menu MP-ASI. Saya memahami SUAP SEHAT adalah pendukung keputusan, bukan pengganti diagnosis medis.</span>
                </label>
            </div>

            <button type="submit" class="btn" style="width:100%">Daftar Sekarang</button>

            <p style="text-align:center;margin-top:1rem;font-size:.9rem;">
                Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--p);font-weight:700;">Masuk di sini</a>
            </p>
        </form>
    </div>
</section>
@endsection

