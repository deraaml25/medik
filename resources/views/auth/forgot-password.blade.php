@extends('layouts.app')

@section('title', 'Lupa Kata Sandi - SUAP SEHAT')

@section('content')
<section class="hero">
    <div class="wrap" style="grid-template-columns:1fr;max-width:540px;">
        <form class="card" method="POST" action="{{ route('password.email') }}">
            @csrf
            <h2>Lupa Kata Sandi</h2>
            <p style="color:var(--mu);margin:.2rem 0 1.2rem;font-size:.9rem;">
                Masukkan alamat email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
            </p>

            <label for="email">Alamat Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required>

            <button type="submit" class="btn" style="width:100%">Kirim Tautan Atur Ulang</button>

            <p style="text-align:center;margin-top:1rem;font-size:.9rem;">
                Ingat kata sandi Anda? <a href="{{ route('login') }}" style="color:var(--p);font-weight:700;">Kembali ke halaman masuk</a>
            </p>
        </form>
    </div>
</section>
@endsection
