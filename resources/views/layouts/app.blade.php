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
    <header style="position:relative;z-index:2;">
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
                    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">
                        <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
                        Dashboard
                    </a>
                    <a href="{{ route('anak.index') }}" class="{{ request()->routeIs('anak.*') ? 'on' : '' }}">
                        <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                        Data anak
                    </a>
                    <a href="{{ route('resep.index') }}" class="{{ request()->routeIs('resep.*') ? 'on' : '' }}">
                        <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H12v18H6.5A2.5 2.5 0 0 1 4 18.5zM20 5.5A2.5 2.5 0 0 0 17.5 3H12v18h5.5a2.5 2.5 0 0 0 2.5-2.5z"/></svg>
                        Resep
                    </a>
                @else
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}">
                        <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18"/><path d="m7 14 4-4 4 3 5-6"/></svg>
                        Ringkasan
                    </a>
                    <a href="{{ route('admin.harga') }}" class="{{ request()->routeIs('admin.harga') ? 'on' : '' }}">
                        <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v10M9.5 9.5a2.5 2.5 0 0 1 5 0c0 1.5-5 1.5-5 3a2.5 2.5 0 0 0 5 0"/></svg>
                        Harga pangan
                    </a>
                    <a href="{{ route('admin.validasi') }}" class="{{ request()->routeIs('admin.validasi') ? 'on' : '' }}">
                        <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 12l2 2 4-4"/><rect x="4" y="4" width="16" height="16" rx="3"/></svg>
                        Validasi resep
                    </a>
                @endif
                <span class="nav-user-pill" title="Akun aktif">
                    <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                    {{ \Illuminate\Support\Str::words(auth()->user()->name, 2, '') }}
                </span>
                <form action="{{ route('logout') }}" method="POST" style="display:inline;margin:0;">
                    @csrf
                    <button type="submit" class="nav-logout" title="Keluar dari akun">
                        <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Keluar
                    </button>
                </form>
            </nav>
        </div>
    </header>
    @else
        @if(!request()->routeIs('login'))
        <header style="position:relative;z-index:2;">
            <div class="wrap top">
                <a href="{{ route('login') }}" class="lg" aria-label="Kembali ke beranda SUAP SEHAT">
                    <svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true">
                        <path d="M4 16 17 5l13 11v13H4z" fill="none" stroke="var(--d)" stroke-width="2" stroke-linejoin="round"/>
                        <path d="M17 25c-6-4-6-8-3-9 2-1 3 1 3 1s1-2 3-1c3 1 3 5-3 9z" fill="var(--p)"/>
                    </svg>
                    <b>SUAP SEHAT</b>
                </a>
                <nav>
                    <a href="{{ route('login') }}">
                        <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                        Halaman Masuk
                    </a>
                </nav>
            </div>
        </header>
        @endif
    @endauth

    <main id="app" style="position:relative;z-index:1;">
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

    <footer class="ft wrap" style="position:relative;z-index:1;">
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
            const openEye = btn.querySelector('[data-eye-open]');
            const closedEye = btn.querySelector('[data-eye-closed]');
            if (openEye && closedEye) {
                openEye.style.display = isHidden ? 'none' : 'block';
                closedEye.style.display = isHidden ? 'block' : 'none';
            }
            btn.setAttribute('aria-pressed', String(isHidden));
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }
    </script>
    @yield('scripts')
</body>
</html>
