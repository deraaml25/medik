@extends('layouts.app')

@section('title', 'Dashboard Orang Tua - SUAP SEHAT')

@section('content')
@php
    $gender = $child ? $child->jenis_kelamin : 'L';
    $isGirl = $gender === 'P';
    $msgMap = [
        'hijau' => 'Pertumbuhan sesuai standar. Teruskan pemberian makan dan pantau tiap bulan.',
        'kuning' => 'Perlu perhatian. Prioritaskan protein hewani dan kontrol rutin ke Posyandu.',
        'merah' => 'Hasil pengukuran memerlukan perhatian segera.',
    ];
    $tipeStatus = is_array($analysis) ? ($analysis['tipe'] ?? []) : [];
    $levelStatus = is_array($analysis) ? ($analysis['level'] ?? null) : null;
    if ($levelStatus === 'kuning' && ! empty($tipeStatus)) {
        $pesanTipe = [];
        if (in_array('kurang', $tipeStatus, true)) {
            $pesanTipe[] = $msgMap['kuning'];
        }
        if (in_array('lebih', $tipeStatus, true)) {
            $pesanTipe[] = 'Berat badan relatif tinggi untuk tinggi badannya. Jangan mengurangi makan anak tanpa saran tenaga kesehatan; hindari gula tambahan dan konsultasikan ke Posyandu/puskesmas.';
        }
        if (in_array('tren', $tipeStatus, true)) {
            $pesanTipe[] = 'Berat badan belum naik dibanding pengukuran sebelumnya. Pantau dan konsultasikan ke Posyandu.';
        }
        if (!empty($pesanTipe)) {
            $msgMap['kuning'] = implode(' ', $pesanTipe);
        }
    }
@endphp

<section class="hero hero-interactive">
    <div class="wrap">
        <div>
            @if(!$child)
                <h1>Halo, {{ auth()->user()->name }}</h1>
                <p>Isi data anak dan pengukuran pertamanya untuk melihat grafik pertumbuhan dan rekomendasi menu MPASI.</p>
                <a href="{{ route('anak.index') }}" class="btn">Isi data anak</a>
            @else
                <h1>{{ $child->nama_panggilan }}</h1>
                @if($analysis)
                    <span class="pill {{ $analysis['level'] }}">Status {{ ucfirst($analysis['level']) }}</span><br>
                    <p>
                        Usia {{ floor($usiaBulan) }} bulan ({{ round($usiaBulan, 1) }} bln).<br>
                        {{ $msgMap[$analysis['level']] }}
                        @if($latest = $child->latestMeasurement)
                            <br><small style="color:var(--mu)">Status berdasarkan pengukuran tanggal {{ $latest->tanggal->format('d/m/Y') }} ({{ $latest->bb }} kg, {{ $latest->tb }} cm)</small>
                        @endif
                    </p>
                    @if($analysis['level'] === 'merah')
                        @include('partials.rujukan', ['tampilkanAlasan' => false])
                    @endif
                    <a href="{{ route('resep.index') }}" class="btn">Lihat resep MPASI</a>
                @else
                    <p>Profil anak sudah tersimpan. Masukkan pengukuran tinggi dan berat badan pertama untuk memantau status gizi.</p>
                    <a href="{{ route('anak.index') }}" class="btn">Catat Pengukuran</a>
                @endif
            @endif
        </div>

        {{-- Ilustrasi Anak SVG Dinamis (Perempuan berkuncir/rok, Laki-laki pendek/kaos) --}}
        <div class="kid-wrap" id="heroKid" title="Tumbuh kembang si kecil">
        <span class="kid-aura" aria-hidden="true"></span>
        <svg class="kid" viewBox="0 0 360 260" aria-hidden="true">
            <circle cx="300" cy="46" r="26" fill="#F7D96B"/>
            <circle cx="300" cy="46" r="38" fill="none" stroke="#F7D96B" stroke-width="6" stroke-dasharray="3 10"/>
            <ellipse cx="70" cy="120" rx="30" ry="46" fill="var(--p)" opacity=".55"/>
            <rect x="66" y="150" width="8" height="50" fill="var(--d)"/>
            <path d="M0 200C90 150 220 235 360 165V260H0Z" fill="var(--w1)"/>
            <path d="M0 235C120 195 240 255 360 215V260H0Z" fill="var(--w2)"/>
            <g class="bob">
                <path d="{{ $isGirl ? 'M150 150h60l14 62h-88z' : 'M152 150h56v58h-56z' }}" fill="var(--p)"/>
                <path d="M164 208v22M196 208v22" stroke="#EBC3A5" stroke-width="8" stroke-linecap="round"/>
                <circle cx="180" cy="120" r="30" fill="#FFE2CC"/>
                @if($isGirl)
                    <circle cx="146" cy="116" r="11" fill="#5B3A2A"/>
                    <circle cx="214" cy="116" r="11" fill="#5B3A2A"/>
                @endif
                <path d="M149 114a31 31 0 0 1 62 0c-14-8-46-8-62 0z" fill="#5B3A2A"/>
                <circle cx="170" cy="124" r="3" fill="#333"/>
                <circle cx="190" cy="124" r="3" fill="#333"/>
                <path d="M172 135q8 7 16 0" stroke="#333" fill="none" stroke-width="2.5" stroke-linecap="round"/>
                <circle cx="162" cy="133" r="5" fill="#FFB4C0" opacity=".7"/>
                <circle cx="198" cy="133" r="5" fill="#FFB4C0" opacity=".7"/>
                <path d="M152 160l-24-14M208 160l24-14" stroke="#EBC3A5" stroke-width="8" stroke-linecap="round"/>
            </g>
        </svg>
        </div>
    </div>
</section>
<script>
    document.getElementById('heroKid')?.addEventListener('click', () => {
        if (typeof window.toast === 'function') {
            window.toast('Pantau rutin berat & tinggi badan si kecil setiap bulan ya!');
        }
    });
</script>

@if($child && $analysis)
<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @if(!empty($dataBasi))
            <div class="warn" role="alert" style="margin-bottom:1.2rem;display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
                <span><b>Perhatian:</b> Data pengukuran sudah lama ({{ $hariSejakUkur }} hari). Ukur ulang di Posyandu agar status dan rekomendasi akurat.</span>
                <a href="{{ route('anak.index') }}#catatan-pengukuran" class="btn sm">Ukur Ulang Sekarang</a>
            </div>
        @endif
        <h2>Status gizi</h2>
        <p style="color:var(--mu);margin:.25rem 0 0;font-size:.9rem;">
            Status berdasarkan pengukuran tanggal {{ $analysis['tanggal_ukur']->format('d/m/Y') }}.
        </p>
        <div class="grid g3" style="margin:1.2rem 0">
            <div class="card chip">
                <small>TB/U (Stunting)</small>
                <big>{{ number_format($analysis['z_tbu'], 1) }}</big>
                <b>{{ $analysis['kat_tbu'] }}</b>
            </div>
            <div class="card chip">
                <small>BB/U (Berat Badan)</small>
                <big>{{ number_format($analysis['z_bbu'], 1) }}</big>
                <b>{{ $analysis['kat_bbu'] }}</b>
            </div>
            <div class="card chip">
                <small>BB/TB (Wasting)</small>
                <big>{{ number_format($analysis['z_bbtb'], 1) }}</big>
                <b>{{ $analysis['kat_bbtb'] }}</b>
            </div>
        </div>

        {{-- Kartu Grafik Pertumbuhan --}}
        <div class="card">
            <div class="top" style="padding:0 0 .6rem">
                <h3>Grafik Pertumbuhan WHO (0-24 Bulan)</h3>
                <nav>
                    <a href="{{ route('dashboard', ['indikator' => 'bb']) }}" class="{{ $indikatorGrafik === 'bb' ? 'on' : '' }}">Berat badan</a>
                    <a href="{{ route('dashboard', ['indikator' => 'tb']) }}" class="{{ $indikatorGrafik === 'tb' ? 'on' : '' }}">Tinggi/panjang</a>
                </nav>
            </div>

            <div class="sc">
                @php
                    $isBB = $indikatorGrafik === 'bb';
                    $W = 600;
                    $H = 320;
                    $m0 = 44;
                    $lo = $isBB ? 2 : 44;
                    $hi = $isBB ? 16 : 95;

                    $coordX = fn($m) => $m0 + ($m / 24.0) * ($W - $m0 - 20);
                    $coordY = fn($val) => $H - 35 - (($val - $lo) / ($hi - $lo)) * ($H - 55);

                    // Ambil titik kurva referensi median, -2, -3, +2 dari GrafikPertumbuhanService
                    $curPoints = function($sdKey) use ($grafikData) {
                        $pts = [];
                        foreach ($grafikData['lms_rows'] ?? [] as $r) {
                            $pts[] = [(float) $r->usia_atau_panjang, (float) $r->{$sdKey}];
                        }
                        return $pts;
                    };

                    $curPath = function($pts) use ($coordX, $coordY) {
                        $d = '';
                        foreach ($pts as $idx => $p) {
                            $x = $coordX($p[0]);
                            $y = $coordY($p[1]);
                            $d .= ($idx === 0 ? 'M' : 'L') . round($x, 1) . ' ' . round($y, 1);
                        }
                        return $d;
                    };

                    $ptsSd0 = $curPoints('sd0');
                    $ptsSd2neg = $curPoints('sd2neg');
                    $ptsSd3neg = $curPoints('sd3neg');
                    $ptsSd2pos = $curPoints('sd2');

                    // Titik ukur anak
                    $childPts = [];
                    foreach ($measurements as $ms) {
                        $mAge = (new \App\Services\ZScoreService())->hitungUsiaBulan($child->tanggal_lahir->format('Y-m-d'), $ms->tanggal->format('Y-m-d'));
                        if ($mAge <= 24) {
                            $val = $isBB ? (float)$ms->bb : (float)$ms->tb;
                            $childPts[] = [$coordX($mAge), $coordY($val), $ms];
                        }
                    }

                    $legendY = function (array $pts, float $fallback) use ($coordY, $H): float {
                        if (empty($pts)) {
                            return $fallback;
                        }
                        $last = end($pts);

                        return max(16.0, min((float) ($H - 42), $coordY($last[1]) + 4));
                    };
                @endphp

                <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Grafik pertumbuhan">
                    {{-- Grid sumbu X --}}
                    @for($m = 0; $m <= 24; $m += 3)
                        <text x="{{ $coordX($m) }}" y="{{ $H - 10 }}" font-size="11" fill="var(--mu)" text-anchor="middle">{{ $m }} bln</text>
                        <line x1="{{ $coordX($m) }}" x2="{{ $coordX($m) }}" y1="10" y2="{{ $H - 35 }}" stroke="var(--s)" stroke-dasharray="2 3"/>
                    @endfor

                    {{-- Grid sumbu Y --}}
                    @php $step = $isBB ? 2 : 10; @endphp
                    @for($v = $lo; $v <= $hi; $v += $step)
                        <text x="{{ $m0 - 6 }}" y="{{ $coordY($v) + 4 }}" font-size="11" fill="var(--mu)" text-anchor="end">{{ $v }}</text>
                        <line x1="{{ $m0 }}" x2="{{ $W - 20 }}" y1="{{ $coordY($v) }}" y2="{{ $coordY($v) }}" stroke="var(--s)"/>
                    @endfor

                    {{-- Garis Kurva Standar WHO --}}
                    <path d="{{ $curPath($ptsSd3neg) }}" fill="none" stroke="var(--r)" stroke-width="2" stroke-dasharray="6 4"/>
                    <path d="{{ $curPath($ptsSd2neg) }}" fill="none" stroke="var(--y)" stroke-width="2" stroke-dasharray="6 4"/>
                    <path d="{{ $curPath($ptsSd0) }}" fill="none" stroke="var(--mu)" stroke-width="2"/>
                    <path d="{{ $curPath($ptsSd2pos) }}" fill="none" stroke="var(--y)" stroke-width="2" stroke-dasharray="6 4"/>

                    {{-- Polylines data anak --}}
                    @if(count($childPts) > 0)
                        <polyline points="{{ implode(' ', array_map(fn($p) => round($p[0],1).','.round($p[1],1), $childPts)) }}" fill="none" stroke="var(--p)" stroke-width="3.5"/>
                        @foreach($childPts as $cp)
                            @php $msItem = $cp[2]; @endphp
                            <circle class="chart-pt" tabindex="0"
                                cx="{{ round($cp[0], 1) }}" cy="{{ round($cp[1], 1) }}" r="6"
                                fill="var(--p)" stroke="#fff" stroke-width="2"
                                data-pt-date="{{ $msItem->tanggal->format('d/m/Y') }}"
                                data-pt-val="{{ $isBB ? $msItem->bb . ' kg' : $msItem->tb . ' cm' }}"
                                data-pt-kat="{{ $msItem->nutritionStatus?->kategori ?? '-' }}">
                                <title>{{ $msItem->tanggal->format('d/m/Y') }}: {{ $isBB ? $msItem->bb . ' kg' : $msItem->tb . ' cm' }}</title>
                            </circle>
                        @endforeach
                    @endif

                    {{-- Label Legenda Dinamis --}}
                    <text x="{{ $W - 24 }}" y="{{ round($legendY($ptsSd2pos, 30), 1) }}" font-size="11" font-weight="700" fill="var(--y)" text-anchor="end">+2 SD</text>
                    <text x="{{ $W - 24 }}" y="{{ round($legendY($ptsSd0, 80), 1) }}" font-size="11" font-weight="700" fill="var(--mu)" text-anchor="end">Median</text>
                    <text x="{{ $W - 24 }}" y="{{ round($legendY($ptsSd2neg, 130), 1) }}" font-size="11" font-weight="700" fill="var(--y)" text-anchor="end">-2 SD</text>
                    <text x="{{ $W - 24 }}" y="{{ round($legendY($ptsSd3neg, 180), 1) }}" font-size="11" font-weight="700" fill="var(--r)" text-anchor="end">-3 SD</text>
                </svg>
                <div style="display:flex;gap:.75rem;flex-wrap:wrap;font-size:.8rem;color:var(--mu);margin-top:.4rem;">
                    <span><strong style="color:var(--p);">&#9679;</strong> Pengukuran anak</span>
                    <span><strong style="color:var(--mu);">&mdash;</strong> Median WHO</span>
                    <span><strong style="color:var(--y);">- -</strong> &plusmn;2 SD (Batas waspada)</span>
                    <span><strong style="color:var(--r);">- -</strong> -3 SD (Batas rujukan)</span>
                </div>
                <div id="chartPointDetail" class="chart-point-info" aria-live="polite">
                    <span>Sentuh atau arahkan kursor ke titik pengukuran untuk melihat detail.</span>
                </div>
                <script>
                    (function () {
                        const detail = document.getElementById('chartPointDetail');
                        const pts = document.querySelectorAll('.chart-pt');
                        function showPt(el) {
                            if (!detail) return;
                            const d = el.dataset.ptDate || '';
                            const v = el.dataset.ptVal || '';
                            const k = el.dataset.ptKat || '';
                            detail.innerHTML = `<span><strong>${d}</strong> &middot; <strong>${v}</strong></span><span style="color:var(--mu);">${k}</span>`;
                        }
                        pts.forEach((pt) => {
                            pt.addEventListener('mouseenter', () => showPt(pt));
                            pt.addEventListener('click', () => showPt(pt));
                            pt.addEventListener('focus', () => showPt(pt));
                        });
                    })();
                </script>
            </div>
        </div>
    </div>
</section>

{{-- Bagian Rencana Makan --}}
<section class="bn b2">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <h2>Rencana makan si kecil</h2>
        <div class="grid g3" style="margin-top:1.2rem">
            <div class="card">
                @php
                    $dashPeriode = session('anggaran_periode', 'harian');
                    $dashAnggaranVal = $dashPeriode === 'mingguan' ? $budgetNominal * 7 : $budgetNominal;
                @endphp
                <h3>Anggaran {{ $dashPeriode === 'mingguan' ? 'mingguan' : 'harian' }}</h3>
                <form action="{{ route('anggaran.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="child_id" value="{{ $child->id }}">
                    <label for="nominal_harian">Tentukan sendiri (Rp)</label>
                    <div style="display:flex;gap:.4rem;margin:.2rem 0 .8rem;">
                        <select name="periode" aria-label="Periode anggaran" style="margin:0;width:auto;">
                            <option value="harian" {{ $dashPeriode !== 'mingguan' ? 'selected' : '' }}>Per Hari</option>
                            <option value="mingguan" {{ $dashPeriode === 'mingguan' ? 'selected' : '' }}>Per Minggu</option>
                        </select>
                        <input id="nominal_harian" name="nominal_harian" type="number" step="100" min="0" value="{{ $dashAnggaranVal }}" style="margin:0;flex:1;">
                    </div>
                    <button type="submit" class="btn sm" style="width:100%;margin-bottom:.5rem;">Simpan Anggaran</button>
                </form>
                <a href="{{ route('resep.index') }}" class="btn sm o" style="width:100%;text-align:center;">Lihat menu MPASI</a>
            </div>

            <div class="card">
                <h3>Tekstur dan frekuensi</h3>
                @if($analysis['usia_bulan'] < 6)
                    <p style="color:var(--r);font-weight:700;">Belum waktunya MPASI. Lanjutkan pemberian ASI eksklusif.</p>
                @else
                    <p><b>{{ (new \App\Services\RekomendasiMenuService())->getTekstur($analysis['usia_bulan']) }}</b></p>
                    <p style="color:var(--mu);margin-top:.4rem;">Frekuensi: {{ (new \App\Services\RekomendasiMenuService())->getFrekuensi($analysis['usia_bulan']) }}</p>
                @endif
            </div>

            <div class="card">
                <h3>Pengukuran terakhir</h3>
                @if($latest = $child->latestMeasurement)
                    <p><b>{{ $latest->tanggal->format('d M Y') }}</b></p>
                    <p>BB: {{ $latest->bb }} kg | TB/PB: {{ $latest->tb }} cm</p>
                    <p style="color:var(--mu);font-size:.85rem;margin-top:.4rem;">
                        Posisi: {{ ucfirst($latest->cara_ukur) }}. Kontrol kembali tiap bulan ke Posyandu.
                    </p>
                @else
                    <p>Belum ada data pengukuran.</p>
                @endif
            </div>
        </div>

        @if($child)
            <div class="card" style="margin-top:1.5rem;">
                <h3>Pengingat</h3>
                @if(!empty($reminders) && $reminders->isNotEmpty())
                    <div style="display:grid;gap:.65rem;margin-top:.75rem;">
                        @foreach($reminders as $rem)
                            @php
                                $selisihHari = (int) today()->diffInDays($rem->jatuh_tempo->copy()->startOfDay(), false);
                            @endphp
                            <div class="surface-box" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
                                <div>
                                    <strong>{{ strtoupper(str_replace('_', ' ', $rem->jenis)) }}</strong>
                                    <span class="tag">{{ $rem->jatuh_tempo->format('d/m/Y') }}</span>
                                    @if($selisihHari < 0)
                                        <span class="tag" style="background:var(--r);color:#fff;">Terlambat {{ abs($selisihHari) }} hari</span>
                                    @elseif($selisihHari === 0)
                                        <span class="tag" style="background:var(--y);color:#fff;">Hari ini</span>
                                    @endif
                                    <div style="font-size:.86rem;color:var(--mu);margin-top:.2rem;">{{ $rem->catatan }}</div>
                                </div>
                                <div style="display:flex;gap:.4rem;">
                                    <form action="{{ route('reminders.selesai', $rem->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn sm">Selesai</button>
                                    </form>
                                    <form action="{{ route('reminders.tunda', $rem->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn o sm">Tunda 7 hari</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p style="font-size:.88rem;color:var(--mu);margin:.5rem 0;">Belum ada pengingat aktif.</p>
                @endif

                <details style="margin-top:.85rem;">
                    <summary style="cursor:pointer;font-weight:600;color:var(--d);font-size:.88rem;">+ Tambah Pengingat Imunisasi (Manual)</summary>
                    <form action="{{ route('reminders.store') }}" method="POST" style="margin-top:.65rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-end;">
                        @csrf
                        <input type="hidden" name="child_id" value="{{ $child->id }}">
                        <div>
                            <label for="rem_tgl">Tanggal</label>
                            <input id="rem_tgl" type="date" name="jatuh_tempo" required style="margin:0;">
                        </div>
                        <div style="flex:1;min-width:180px;">
                            <label for="rem_cat">Catatan</label>
                            <input id="rem_cat" type="text" name="catatan" placeholder="Misal: Imunisasi campak" style="margin:0;">
                        </div>
                        <button type="submit" class="btn sm">Simpan</button>
                    </form>
                </details>
            </div>
        @endif

        <div style="margin-top:2.25rem;">
            @include('partials.edukasi-video')
        </div>
    </div>
</section>
@else
<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @include('partials.edukasi-video')
    </div>
</section>
@endif
@endsection

