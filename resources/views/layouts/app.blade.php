<!DOCTYPE html>
<html lang="id" data-t="{{ isset($child) && $child ? ($child->jenis_kelamin === 'P' ? 'g' : 'b') : 'n' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'SUAP SEHAT')</title>
    <meta name="color-scheme" content="light dark">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400&family=Nunito:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @yield('styles')
    <style>
        header {
            position: sticky;
            top: 0;
            z-index: 40;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            background: rgba(255, 255, 255, .86);
            border-bottom: 1px solid rgba(15, 23, 42, .06);
        }
        header .top { position: relative; display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: flex-start; }
        .nav-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            padding: 0;
            border-radius: 10px;
            border: 1px solid rgba(15, 23, 42, .12);
            background: #fff;
            color: var(--d, #1e293b);
            cursor: pointer;
            flex-shrink: 0;
        }
        .nav-toggle:hover { background: rgba(15, 23, 42, .04); }
        header nav {
            display: none;
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            width: 230px;
            flex-direction: column;
            align-items: stretch;
            gap: .25rem;
            padding: .55rem;
            background: #fff;
            border: 1px solid rgba(15, 23, 42, .08);
            border-radius: 16px;
            box-shadow: 0 14px 34px -10px rgba(15, 23, 42, .22);
            z-index: 50;
        }
        header nav.open { display: flex; }
        header nav a, header nav button {
            padding: .52rem .85rem;
            font-size: .88rem;
            border-radius: 10px;
            line-height: 1.25;
            text-align: left;
            width: 100%;
            box-sizing: border-box;
            transition: background-color .15s ease, color .15s ease, border-color .15s ease;
        }
        header nav form button[type="submit"] {
            background: transparent;
            border: 1px solid rgba(100, 116, 139, .28);
            color: var(--mu, #64748b);
        }
        header nav form button[type="submit"]:hover {
            background: rgba(220, 38, 38, .08);
            border-color: rgba(220, 38, 38, .35);
            color: #b91c1c;
        }
        /* Modern symmetrical polish across pages */
        .hero { padding: 1.5rem 0 !important; background: linear-gradient(180deg, rgba(255,255,255,0) 0%, rgba(253, 242, 248, .5) 100%); }
        .hero .wrap { gap: .6rem; }
        .hero h1, .hero p { margin: 0; }
        .tag { border-radius: 999px; font-weight: 600; white-space: nowrap; }
        .btn:not(.o) { background: var(--p); }
        .card {
            border: 1px solid rgba(15, 23, 42, .06);
            box-shadow: 0 10px 28px -14px rgba(15, 23, 42, .14);
            border-radius: 18px;
        }
        .btn {
            border-radius: 12px;
            transition: transform .15s ease, box-shadow .15s ease, opacity .15s ease;
        }
        .btn:hover { transform: translateY(-1px); }
        input:not([type="checkbox"]):not([type="radio"]), select, textarea {
            border-radius: 12px;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        input:not([type="checkbox"]):not([type="radio"]):focus, select:focus, textarea:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(219, 39, 119, .15);
        }
        table { border-collapse: collapse; width: 100%; }
        table th {
            font-weight: 700;
            text-align: left;
            font-size: .78rem;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--mu, #64748b);
            background: rgba(15, 23, 42, .025);
            padding: .75rem .85rem;
            border-bottom: 1px solid rgba(15, 23, 42, .08);
        }
        table th, table td { vertical-align: middle; }
        table tbody td {
            padding: .8rem .85rem;
            border-bottom: 1px solid rgba(15, 23, 42, .05);
        }
        table tbody tr:last-child td { border-bottom: none; }
        table tbody tr { transition: background-color .15s ease; }
        table tbody tr:hover { background: rgba(15, 23, 42, .02); }
        /* Rapikan paginasi Laravel tanpa Tailwind full */
        nav[aria-label="Pagination Navigation"] {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .5rem;
            margin-top: 1.25rem;
            font-size: .88rem;
        }
        nav[aria-label="Pagination Navigation"] > div:first-child {
            display: none;
        }
        nav[aria-label="Pagination Navigation"] svg {
            width: 18px;
            height: 18px;
            display: inline-block;
            vertical-align: middle;
        }
        nav[aria-label="Pagination Navigation"] > div:last-child {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .5rem;
        }
        nav[aria-label="Pagination Navigation"] > div:last-child > div:last-child > span {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
        }
        nav[aria-label="Pagination Navigation"] a,
        nav[aria-label="Pagination Navigation"] span[aria-current="page"] > span,
        nav[aria-label="Pagination Navigation"] span[aria-disabled="true"] > span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
            height: 36px;
            padding: 0 .65rem;
            border-radius: 10px;
            text-decoration: none;
            background: #fff;
            border: 1px solid rgba(15, 23, 42, .08);
            color: var(--tx, #1e293b);
            box-sizing: border-box;
        }
        nav[aria-label="Pagination Navigation"] span[aria-current="page"] > span {
            background: var(--p, #db2777);
            color: #fff;
            border-color: transparent;
            font-weight: 700;
        }
        /* Modern subtle animations */
        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes dropIn {
            from { opacity: 0; transform: translateY(-6px) scale(.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .hero .wrap, main .card {
            animation: fadeSlideUp .38s cubic-bezier(.22, 1, .36, 1) both;
        }
        main .card:nth-child(2) { animation-delay: .05s; }
        main .card:nth-child(3) { animation-delay: .1s; }
        main .card:nth-child(4) { animation-delay: .15s; }
        header nav.open {
            animation: dropIn .18s cubic-bezier(.22, 1, .36, 1) both;
        }
        main .card {
            transition: transform .22s cubic-bezier(.22, 1, .36, 1), box-shadow .22s ease;
        }
        main .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 18px 38px -16px rgba(15, 23, 42, .18);
        }
        .btn:hover {
            box-shadow: 0 6px 16px -4px rgba(219, 39, 119, .26);
        }
        details[open] > *:not(summary) {
            animation: fadeSlideUp .22s ease both;
        }
        .btn:active {
            transform: translateY(0) scale(.98);
        }
        @keyframes gentleFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-2.5px); }
        }
        header .lg svg {
            animation: gentleFloat 3.2s ease-in-out infinite;
        }
        .btn {
            position: relative;
            overflow: hidden;
        }
        .btn::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 60%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.28), transparent);
            transition: left .45s ease;
        }
        .btn:hover::after {
            left: 130%;
        }
        header nav a.on {
            background: var(--p);
            color: #fff !important;
            font-weight: 700;
            box-shadow: 0 4px 12px -3px rgba(15, 23, 42, .22);
        }
        .tag {
            transition: transform .15s ease;
        }
        .tag:hover {
            transform: translateY(-1px);
        }
        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(15, 23, 42, .18); border-radius: 999px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(15, 23, 42, .3); }
        body { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }
        footer.ft { opacity: .85; font-size: .84rem; padding-top: 1.5rem; padding-bottom: 2rem; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>
<body>
    @auth
    <header>
        <div class="wrap top">
            <button type="button" id="navToggleBtn" class="nav-toggle" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="navMenu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="lg">
                <svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true">
                    <path d="M4 16 17 5l13 11v13H4z" fill="none" stroke="var(--d)" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M17 25c-6-4-6-8-3-9 2-1 3 1 3 1s1-2 3-1c3 1 3 5-3 9z" fill="var(--p)"/>
                </svg>
                <b>SUAP SEHAT</b>
            </a>
            <nav id="navMenu">
                @if(auth()->user()->isOrtu())
                    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">Dashboard</a>
                    <a href="{{ route('anak.index') }}" class="{{ request()->routeIs('anak.*') ? 'on' : '' }}">Data anak</a>
                    <a href="{{ route('resep.index') }}" class="{{ request()->routeIs('resep.*') ? 'on' : '' }}">Resep</a>
                    <a href="{{ route('katalog-resep.index') }}" class="{{ request()->routeIs('katalog-resep.*') ? 'on' : '' }}">Katalog</a>
                    <a href="{{ route('materi.index') }}" class="{{ request()->routeIs('materi.*') ? 'on' : '' }}">Materi</a>
                    <a href="{{ route('privasi.index') }}" class="{{ request()->routeIs('privasi.*') ? 'on' : '' }}">Privasi &amp; Data</a>
                    @php
                        $navChildren = auth()->user()->children()->orderBy('id')->get();
                        $navAktifId = session('anak_aktif_id') ?? $navChildren->first()?->id;
                    @endphp
                    @if($navChildren->count() > 1)
                        <form action="{{ route('anak.pilih') }}" method="POST" style="display:inline;margin:0;">
                            @csrf
                            <select name="child_id" aria-label="Pilih anak aktif" onchange="this.form.submit()" style="margin:0;padding:.3rem .6rem;width:auto;font-size:.85rem;border-radius:999px;">
                                @foreach($navChildren as $nc)
                                    <option value="{{ $nc->id }}" {{ (int) $navAktifId === (int) $nc->id ? 'selected' : '' }}>{{ $nc->nama_panggilan }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                @else
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}">Ringkasan</a>
                    <a href="{{ route('admin.harga') }}" class="{{ request()->routeIs('admin.harga') ? 'on' : '' }}">Harga pangan</a>
                    <a href="{{ route('admin.resep.index') }}" class="{{ request()->routeIs('admin.resep.*') ? 'on' : '' }}">Kelola resep</a>
                    <a href="{{ route('admin.materi.index') }}" class="{{ request()->routeIs('admin.materi.*') ? 'on' : '' }}">Kelola materi</a>
                    <a href="{{ route('admin.validasi') }}" class="{{ request()->routeIs('admin.validasi*') ? 'on' : '' }}">Validasi</a>
                @endif
                <form action="{{ route('logout') }}" method="POST" style="display:inline;margin:0;">
                    @csrf
                    <button type="submit">Keluar</button>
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
    </script>
    @yield('scripts')
    @auth
    <script>
        (function () {
            const btn = document.getElementById('navToggleBtn');
            const menu = document.getElementById('navMenu');
            if (!btn || !menu) return;
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                const open = menu.classList.toggle('open');
                btn.setAttribute('aria-expanded', String(open));
            });
            document.addEventListener('click', function (e) {
                if (!menu.contains(e.target) && !btn.contains(e.target)) {
                    menu.classList.remove('open');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
        })();
    </script>
    @endauth
</body>
</html>

