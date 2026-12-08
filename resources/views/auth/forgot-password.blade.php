@extends('layouts.app')

@section('title', 'Lupa Kata Sandi - SUAP SEHAT')

@section('content')
@include('partials.auth-bg')
<section class="auth-scene">
    <div class="wrap auth-card-wrap">
        <a href="{{ route('login') }}" class="back-link">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            Kembali ke Masuk
        </a>
        <form class="card auth-card" method="POST" action="{{ route('password.email') }}">
            @csrf
            <h2>Lupa Kata Sandi</h2>
            <p style="color:var(--mu);margin:.25rem 0 1.2rem;font-size:.9rem;">
                Masukkan alamat email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
            </p>

            <label for="email">Alamat Email</label>
            <input id="email" name="email" type="email" placeholder="nama@email.com" value="{{ old('email') }}" required>

            <button type="submit" class="btn" style="width:100%">Kirim Tautan Atur Ulang</button>

            <p class="auth-footer">
                Ingat kata sandi Anda? <a href="{{ route('login') }}" class="auth-link">Masuk di sini</a>
            </p>
        </form>
    </div>
</section>
@endsection
