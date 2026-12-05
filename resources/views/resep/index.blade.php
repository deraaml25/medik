@extends('layouts.app')

@section('title', 'Buku Resep MPASI - SUAP SEHAT')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem;">
            <div>
                <h1>Resep MPASI (Mode Daftar)</h1>
                <p>Menu harian seimbang dari pangan lokal, disusun sesuai usia, status gizi, pantangan alergi, dan batas anggaran keluarga.</p>
            </div>
            <a href="{{ route('buku-resep.index', ['rotasi' => $rotasi ?? 0]) }}" class="btn">Buka Tampilan Buku Resep</a>
        </div>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @php
            $isRujukan = $dataResep && (($dataResep['mode'] ?? 'rumahan') === 'rujukan');
        @endphp

        @if($isRujukan)
            @include('partials.rujukan', ['tampilkanAlasan' => true, 'alasanMerah' => $alasanMerah ?? []])
        @endif

        @if(!empty($dataBasi))
            <div class="warn" role="alert" style="margin-bottom:1.2rem;">
                <b>Perhatian:</b> Data pengukuran sudah lama ({{ $hariSejakUkur }} hari). Ukur ulang di Posyandu agar status dan rekomendasi akurat.
            </div>
        @endif

        @if(!$child || !$child->latestMeasurement)
            <div class="card">
                <h2>Belum Ada Data Pengukuran</h2>
                <p>Silakan isi profil anak dan catat hasil pengukuran pertama agar menu MPASI dapat dihitung secara akurat sesuai status gizinya.</p>
                <a href="{{ route('anak.index') }}" class="btn">Isi Data Anak</a>
            </div>
        @elseif(!$dataResep['bisa_mpasi'])
            <div class="warn r">
                <b>Anak berusia di bawah 6 bulan.</b><br>
                {{ $dataResep['pesan'] }} Konsultasikan ke dokter anak atau bidan/tenaga kesehatan terdekat untuk panduan tumbuh kembang.
            </div>
        @else
            @if($isRujukan)
                <details class="card" style="margin-top:1rem;">
                    <summary style="cursor:pointer;font-weight:800;color:var(--d);padding:.25rem 0;">
                        Menu pendukung sementara (bukan pengganti penanganan tenaga kesehatan)
                    </summary>
                    <div style="margin-top:1rem;">
            @endif

            {{-- Ringkasan Aturan Makan & Anggaran --}}
            <div class="card">
                <h2>Menu Sehari untuk {{ $child->nama_panggilan }} ({{ floor($usiaBulan) }} bulan)</h2>
                <p style="margin:.3rem 0">
                    Frekuensi makan: <b>{{ $dataResep['frekuensi'] }}</b>. Tekstur: <b>{{ $dataResep['tekstur'] }}</b>.
                </p>

                @if($isRujukan)
                    <div class="warn r">
                        <b>Catatan Informasi Pendukung:</b> Susunan menu sementara ini memuat minimal {{ $dataResep['minimal_hewani'] }} sajian protein hewani sebagai referensi pangan harian sambil menunggu pemeriksaan tenaga kesehatan.
                    </div>
                @elseif($level === 'kuning')
                    <div class="warn">
                        <b>Status Kuning:</b> Rekomendasi menu otomatis memuat <b>minimal {{ $dataResep['minimal_hewani'] }} sajian protein hewani</b> tinggi zat besi & seng untuk membantu kejar tumbuh.
                    </div>
                @endif

                @if(count($dataResep['alergi']) > 0)
                    <p style="font-size:.9rem;color:var(--mu);">
                        Bahan terkait alergi dikecualikan dari resep: <b>{{ implode(', ', $dataResep['alergi']) }}</b>.
                    </p>
                @endif

                {{-- Input Pengaturan Anggaran (bebas nominal termasuk anggaran sangat kecil) --}}
                <div style="margin:1rem 0;max-width:420px;">
                    <form action="{{ route('anggaran.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="child_id" value="{{ $child->id }}">
                        <label for="bd">Anggaran MPASI per hari (Rp)</label>
                        <div style="display:flex;gap:.5rem;">
                            <input id="bd" name="nominal_harian" type="number" step="100" min="0" value="{{ $dataResep['anggaran'] }}" style="margin:0;">
                            <button type="submit" class="btn sm">Ubah</button>
                        </div>
                    </form>
                </div>

                {{-- Status Anggaran --}}
                @if($dataResep['anggaran_terlalu_kecil'])
                    <div class="warn r" style="margin:.8rem 0;">
                        <b>Mohon maaf, tidak ada kombinasi menu MP-ASI untuk anggaran Rp {{ number_format($dataResep['anggaran'], 0, ',', '.') }} per hari.</b><br>
                        Anggaran minimum yang disarankan berdasarkan porsi bahan terpakai adalah <b>Rp {{ number_format($dataResep['anggaran_minimum'], 0, ',', '.') }}</b> per hari.
                        Silakan tanyakan program Pemberian Makanan Tambahan (PMT) atau bantuan gizi di Puskesmas atau Posyandu terdekat.
                        <form action="{{ route('anggaran.update') }}" method="POST" style="margin-top:.75rem;">
                            @csrf
                            <input type="hidden" name="child_id" value="{{ $child->id }}">
                            <input type="hidden" name="nominal_harian" value="{{ $dataResep['anggaran_minimum'] }}">
                            <button type="submit" class="btn sm">Gunakan Anggaran Minimum (Rp {{ number_format($dataResep['anggaran_minimum'], 0, ',', '.') }})</button>
                        </form>
                    </div>
                @elseif(!$dataResep['masuk_anggaran'])
                    <div class="warn r" style="margin:.8rem 0;">
                        <b>Variasi menu ini (Rp {{ number_format($dataResep['total_biaya'], 0, ',', '.') }}) melebihi anggaran Rp {{ number_format($dataResep['anggaran'], 0, ',', '.') }} per hari.</b><br>
                        Silakan kembali ke menu yang sesuai anggaran atau naikkan batas anggaran harian Anda.
                        <div style="margin-top:.75rem;display:flex;gap:.5rem;flex-wrap:wrap;">
                            <a href="{{ route('resep.index', ['rotasi' => 0]) }}" class="btn sm">Kembali ke Menu Sesuai Anggaran</a>
                            <a href="{{ route('resep.index', ['rotasi' => $rotasi + 1]) }}" class="btn o sm">Coba Variasi Lain</a>
                        </div>
                    </div>
                @else
                    <div style="margin:.8rem 0;padding:.85rem 1rem;background:var(--s);border-radius:14px;">
                        <p style="margin:0;font-size:.95rem;">
                            <b>Total Nilai Porsi Menu: Rp {{ number_format($dataResep['total_biaya'], 0, ',', '.') }}</b> dari anggaran <b>Rp {{ number_format($dataResep['anggaran'], 0, ',', '.') }}</b>.
                            <span style="color:var(--g);font-weight:700;">✓ Menu masuk anggaran keluarga.</span>
                        </p>
                    </div>
                @endif
            </div>

            @if(!$dataResep['anggaran_terlalu_kecil'] && $dataResep['masuk_anggaran'])
                @php
                    $waktuMakan = ['Makan Pagi', 'Makan Siang', 'Makan Malam'];
                    $totalHalaman = count($dataResep['menu']);
                @endphp

                {{-- Toolbar Buku Resep --}}
                <div class="book-toolbar">
                    <div>
                        <h2 style="font-size:1.5rem;color:var(--d);">Buka Halaman Resep Hari Ini</h2>
                        <small style="color:var(--mu);">Klik tab waktu makan untuk membalik halaman buku resep.</small>
                    </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                    <button type="button" id="btnToggleAll" class="btn o sm" onclick="toggleAllBookPages()">Lihat Semua Halaman</button>
                    <a href="{{ route('resep.index', ['rotasi' => $rotasi + 1]) }}" class="btn sm">Variasi Menu Lain</a>
                </div>
            </div>

            {{-- Tab Penanda Buku (Makan Pagi, Siang, Malam) --}}
            <div class="book-tabs" role="tablist" aria-label="Pilihan Halaman Resep">
                @foreach($dataResep['menu'] as $idx => $r)
                    <button type="button"
                        class="book-tab {{ $idx === 0 ? 'active' : '' }}"
                        data-page-tab="{{ $idx }}"
                        onclick="openBookPage({{ $idx }})">
                        <span class="tag {{ $r['hewani'] ? 'h' : '' }}">{{ $r['hewani'] ? 'Hewani' : 'Nabati' }}</span>
                        <span class="tag">{{ $waktuMakan[$idx] ?? 'Makan' }}</span>
                        <span class="book-tab-title">{{ $r['nama'] }}</span>
                        <small style="color:var(--mu);">Nilai porsi: Rp {{ number_format($r['biaya'], 0, ',', '.') }}</small>
                    </button>
                @endforeach
            </div>

            {{-- Buku Resep Terbuka (2 Halaman Kiri & Kanan) --}}
            <div id="recipeBookContainer">
                @foreach($dataResep['menu'] as $idx => $r)
                    @php
                        $langkahItems = array_values(array_filter(array_map('trim', explode('.', $r['langkah']))));
                    @endphp
                    <div class="book-shell book-spread-wrap {{ $idx === 0 ? '' : 'is-hidden' }}" data-book-page="{{ $idx }}">
                        <article class="book-spread {{ $idx === 0 ? '' : 'hidden-page' }}">
                            {{-- Halaman Kiri: Info & Bahan + URT --}}
                            <div class="book-page left">
                                <div>
                                    <div class="book-header">
                                        <div>
                                            <span class="tag {{ $r['hewani'] ? 'h' : '' }}">{{ $r['hewani'] ? 'Hewani' : 'Nabati' }}</span>
                                            <span class="tag">{{ $waktuMakan[$idx] ?? 'Makan' }}</span>
                                        </div>
                                        <span class="book-page-num">Hal. {{ $idx + 1 }} / {{ $totalHalaman }}</span>
                                    </div>

                                    <h3 class="book-title">{{ $r['nama'] }}</h3>

                                    <div class="book-meta">
                                        <span>Rp {{ number_format($r['biaya'], 0, ',', '.') }} / porsi</span>
                                        <span>{{ explode(':', $dataResep['tekstur'])[0] }}</span>
                                    </div>

                                    <b style="font-size:.9rem;display:block;margin-bottom:.5rem;">Bahan &amp; Takaran Porsi:</b>
                                    <ul class="book-ing-list">
                                        @foreach($r['bahan'] as $b)
                                            <li>
                                                <div>
                                                    <b>{{ $b['nama'] }}</b>: {{ $b['gram'] }} gram
                                                    @if(!empty($b['urt']))
                                                        <span class="book-ing-urt">Takaran dapur: {{ $b['urt'] }}</span>
                                                    @endif
                                                </div>
                                                <small style="color:var(--mu);white-space:nowrap;">Rp {{ number_format($b['biaya'], 0, ',', '.') }}</small>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div style="margin-top:1rem;font-size:.82rem;color:var(--mu);">
                                    Takaran porsi disesuaikan untuk usia {{ floor($usiaBulan) }} bulan (faktor {{ $dataResep['faktor_porsi'] }}×).
                                </div>
                            </div>

                            {{-- Halaman Kanan: Langkah Memasak & Navigasi Halaman --}}
                            <div class="book-page right">
                                <div>
                                    <div class="book-header">
                                        <span class="book-page-num">Cara Mengolah</span>
                                        <span class="book-page-num">{{ $waktuMakan[$idx] ?? 'Makan' }}</span>
                                    </div>

                                    <ol class="book-steps">
                                        @foreach($langkahItems as $step)
                                            <li>{{ $step }}.</li>
                                        @endforeach
                                    </ol>

                                    <div class="book-tip">
                                        <b>Panduan Tekstur:</b> {{ $dataResep['tekstur'] }}.
                                    </div>
                                </div>

                                <div class="book-nav">
                                    <button type="button" class="btn o sm" onclick="openBookPage({{ ($idx - 1 + $totalHalaman) % $totalHalaman }})">← Sebelumnya</button>
                                    <span class="book-page-num">Halaman {{ $idx + 1 }} dari {{ $totalHalaman }}</span>
                                    <button type="button" class="btn sm" onclick="openBookPage({{ ($idx + 1) % $totalHalaman }})">Berikutnya →</button>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            {{-- Daftar Belanja Warung (Satuan Utuh Eceran) --}}
            @if(!empty($dataResep['belanja_warung']['items']))
                @php
                    $bahanSegar = array_filter($dataResep['belanja_warung']['items'], fn ($i) => !$i['stok_dapur']);
                    $stokDapur = array_filter($dataResep['belanja_warung']['items'], fn ($i) => $i['stok_dapur']);
                @endphp
                <div class="shop-card">
                    <div class="shop-head">
                        <div class="shop-head-left">
                            <div class="shop-blob" aria-hidden="true">
                                <svg viewBox="0 0 24 24">
                                    <path d="M6 10h12l-1.2 9H7.2L6 10Z"/>
                                    <path d="M9 10V7a3 3 0 0 1 6 0v3"/>
                                </svg>
                            </div>
                            <div>
                                <h3 style="font-size:1.35rem;">Belanja di Warung Hari Ini</h3>
                                <p style="margin:.15rem 0 0;font-size:.88rem;color:var(--mu);">
                                    Satuan eceran untuk 3 menu di atas. Centang bahan yang sudah dibeli (sisa bisa untuk besok).
                                </p>
                            </div>
                        </div>
                        <div class="shop-total">
                            <small>Estimasi Uang Belanja</small>
                            <big>Rp {{ number_format($dataResep['belanja_warung']['total_belanja_warung'], 0, ',', '.') }}</big>
                        </div>
                    </div>

                    @if(count($bahanSegar) > 0)
                        <div class="shop-list">
                            @foreach($bahanSegar as $item)
                                <label class="shop-row">
                                    <span class="shop-row-main">
                                        <input type="checkbox">
                                        <span>
                                            <span class="shop-row-title">
                                                {{ $item['nama'] }}
                                                <span class="shop-unit">{{ $item['saran_beli'] }}</span>
                                            </span>
                                            <small class="shop-row-sub">Pakai {{ $item['total_gram'] }} g · {{ $item['catatan_sisa'] }}</small>
                                        </span>
                                    </span>
                                    <span class="shop-price">Rp {{ number_format($item['estimasi_harga'], 0, ',', '.') }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @if(count($stokDapur) > 0)
                        <div class="shop-pantry">
                            <b>Stok Dapur (ambil secukupnya):</b>
                            @foreach($stokDapur as $sd)
                                <span class="shop-pantry-chip">{{ $sd['nama'] }} ({{ $sd['total_gram'] }} g)</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
            @endif

            @if($isRujukan)
                    </div>
                </details>
            @endif

            <p class="foot" style="padding:1rem 0">
                Harga estimasi pangan lokal dapat diubah admin sesuai kondisi wilayah Anda.
            </p>
        @endif
    </div>
</section>
@endsection

@section('scripts')
<script>
    let showAllPages = false;

    function openBookPage(index) {
        if (showAllPages) {
            toggleAllBookPages();
        }
        document.querySelectorAll('[data-page-tab]').forEach((tab, i) => {
            tab.classList.toggle('active', i === index);
        });
        document.querySelectorAll('[data-book-page]').forEach((shell, i) => {
            const spread = shell.querySelector('.book-spread');
            if (i === index) {
                shell.style.display = 'block';
                spread.classList.remove('hidden-page');
            } else {
                shell.style.display = 'none';
                spread.classList.add('hidden-page');
            }
        });
    }

    function toggleAllBookPages() {
        showAllPages = !showAllPages;
        const container = document.getElementById('recipeBookContainer');
        const btn = document.getElementById('btnToggleAll');
        container.classList.toggle('book-all-mode', showAllPages);
        btn.textContent = showAllPages ? 'Tampilan 1 Halaman Buku' : 'Lihat Semua Halaman';

        document.querySelectorAll('[data-book-page]').forEach((shell, i) => {
            const spread = shell.querySelector('.book-spread');
            if (showAllPages) {
                shell.style.display = 'block';
                spread.classList.remove('hidden-page');
            } else {
                const activeTab = document.querySelector('.book-tab.active');
                const activeIdx = activeTab ? parseInt(activeTab.dataset.pageTab, 10) : 0;
                const isActive = (i === activeIdx);
                shell.style.display = isActive ? 'block' : 'none';
                spread.classList.toggle('hidden-page', !isActive);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        openBookPage(0);
    });
</script>
@endsection
