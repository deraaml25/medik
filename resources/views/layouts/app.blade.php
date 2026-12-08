<!DOCTYPE html>
<html lang="id" data-t="{{ isset($child) && $child ? ($child->jenis_kelamin === 'P' ? 'g' : 'b') : 'n' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'SUAP SEHAT')</title>
    <meta name="color-scheme" content="light dark">
    @vite(['resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @yield('styles')
</head>
<body>
    @auth
    <header>
        <div class="wrap top">
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="lg">
                <svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true">
                    <path d="M4 16 17 5l13 11v13H4z" fill="none" stroke="var(--d)" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M17 25c-6-4-6-8-3-9 2-1 3 1 3 1s1-2 3-1c3 1 3 5-3 9z" fill="var(--p)"/>
                </svg>
                <b>SUAP SEHAT</b>
            </a>
            <nav>
                @if(auth()->user()->isOrtu())
                    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">Dashboard</a>
                    <a href="{{ route('anak.index') }}" class="{{ request()->routeIs('anak.*') ? 'on' : '' }}">Data anak</a>
                    <a href="{{ route('resep.index') }}" class="{{ request()->routeIs('resep.*') ? 'on' : '' }}">Resep</a>
                @else
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}">Ringkasan</a>
                    <a href="{{ route('admin.harga') }}" class="{{ request()->routeIs('admin.harga') ? 'on' : '' }}">Harga pangan</a>
                    <a href="{{ route('admin.validasi') }}" class="{{ request()->routeIs('admin.validasi') ? 'on' : '' }}">Validasi resep</a>
                @endif
                <form action="{{ route('logout') }}" method="POST" style="display:inline;margin:0;">
                    @csrf
                    <button type="submit" class="nav-logout">Keluar</button>
                </form>
            </nav>
        </div>
    </header>
    @endauth

    <main id="app">
        @if(session('success') || session('status'))
            <div class="wrap" style="padding-top:1rem;padding-bottom:0;">
                <div class="alert-success">{{ session('success') ?? session('status') }}</div>
            </div>
        @endif
        @if($errors->any())
            <div class="wrap" style="padding-top:1rem;padding-bottom:0;">
                <div class="alert-error">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="ft wrap">
        SUAP SEHAT adalah pendukung keputusan, bukan diagnosis. Konsultasikan ke tenaga kesehatan untuk keputusan medis.
    </footer>

    <div id="toast" role="status"></div>

    <script>
        function toast(msg) {
            const el = document.getElementById('toast');
            if (!el) return;
            el.textContent = msg;
            el.style.display = 'block';
            clearTimeout(window._toastTimeout);
            window._toastTimeout = setTimeout(() => {
                el.style.display = 'none';
            }, 3200);
        }

        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Tutup' : 'Lihat';
            btn.setAttribute('aria-pressed', String(isHidden));
        }
    </script>
    @yield('scripts')
</body>
</html>

