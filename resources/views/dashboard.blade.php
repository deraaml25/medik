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
    $tipeStatus = $analysis->tipe ?? [];
    if (($analysis?->level ?? null) === 'kuning' && !empty($tipeStatus)) {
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

<section class="hero">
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
</section>

@if($child && $analysis)
<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @if(!empty($dataBasi))
            <div class="warn" role="alert" style="margin-bottom:1.2rem;">
                <b>Perhatian:</b> Data pengukuran sudah lama ({{ $hariSejakUkur }} hari). Ukur ulang di Posyandu agar status dan rekomendasi akurat.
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
                @endphp

                <style>
                    @keyframes drawChartLine {
                        from { stroke-dashoffset: 1200; }
                        to { stroke-dashoffset: 0; }
                    }
                    @keyframes popDot {
                        from { opacity: 0; transform: scale(0); }
                        to { opacity: 1; transform: scale(1); }
                    }
                    svg[aria-label="Grafik pertumbuhan"] path {
                        stroke-dasharray: 1200;
                        stroke-dashoffset: 1200;
                        animation: drawChartLine 1.1s cubic-bezier(.22, 1, .36, 1) forwards;
                    }
                    svg[aria-label="Grafik pertumbuhan"] circle {
                        transform-box: fill-box;
                        transform-origin: center;
                        animation: popDot .4s cubic-bezier(.22, 1, .36, 1) .65s both;
                    }
                </style>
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
                            <circle cx="{{ round($cp[0], 1) }}" cy="{{ round($cp[1], 1) }}" r="6" fill="var(--p)" stroke="#fff" stroke-width="2"/>
                        @endforeach
                    @endif

                    {{-- Label Legenda --}}
                    <text x="{{ $W - 25 }}" y="30" font-size="11" fill="var(--y)" text-anchor="end">+2 SD</text>
                    <text x="{{ $W - 25 }}" y="80" font-size="11" fill="var(--mu)" text-anchor="end">Median</text>
                    <text x="{{ $W - 25 }}" y="130" font-size="11" fill="var(--y)" text-anchor="end">-2 SD</text>
                    <text x="{{ $W - 25 }}" y="180" font-size="11" fill="var(--r)" text-anchor="end">-3 SD</text>
                </svg>
                <div style="margin-top:.75rem;padding:.75rem .9rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;font-size:.84rem;color:var(--mu);line-height:1.5;">
                    <strong style="color:var(--tx);">Cara membaca grafik:</strong>
                    <span style="display:inline-block;margin-right:.6rem;">&bull; <b>Titik pink</b>: posisi anak Anda</span>
                    <span style="display:inline-block;margin-right:.6rem;">&bull; <b>Garis abu-abu (Median)</b>: rata-rata seusianya</span>
                    <span style="display:inline-block;margin-right:.6rem;">&bull; <b>Di antara garis kuning (-2 SD s.d. +2 SD)</b>: rentang normal</span>
                    <span style="display:inline-block;">&bull; <b>Di bawah -2 SD / -3 SD</b>: perlu dipantau atau konsultasi ke Posyandu/puskesmas</span>
                </div>
            </div>
        </div>

        @if($child)
            @if(($materiRekomendasi ?? collect())->isNotEmpty() || ($resepRekomendasi ?? collect())->isNotEmpty())
                <div class="card" style="margin-top:1.5rem;">
                    <h3>Untuk usia {{ floor($usiaBulan) }} bulan</h3>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;margin-top:.75rem;">
                        @if($materiRekomendasi->isNotEmpty())
                            <div>
                                <strong style="font-size:.9rem;display:block;margin-bottom:.4rem;">Materi Pilihan</strong>
                                <div style="display:grid;gap:.5rem;">
                                    @foreach($materiRekomendasi as $mr)
                                        <a href="{{ route('materi.show', $mr->slug) }}" style="display:block;padding:.6rem .75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;text-decoration:none;color:inherit;">
                                            <span class="tag">{{ $mr->kategori }}</span>
                                            <div style="font-weight:700;margin-top:.25rem;">{{ $mr->judul }}</div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if($resepRekomendasi->isNotEmpty())
                            <div>
                                <strong style="font-size:.9rem;display:block;margin-bottom:.4rem;">Resep Sesuai Usia</strong>
                                <div style="display:grid;gap:.5rem;">
                                    @foreach($resepRekomendasi as $rr)
                                        <a href="{{ route('katalog-resep.show', $rr->id) }}" style="display:block;padding:.6rem .75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;text-decoration:none;color:inherit;">
                                            <span class="tag">{{ ucfirst($rr->tekstur ?? 'lumat') }}</span>
                                            <div style="font-weight:700;margin-top:.25rem;">{{ $rr->nama }}</div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        @endif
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
                <h3>Anggaran harian</h3>
                <form action="{{ route('anggaran.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="child_id" value="{{ $child->id }}">
                    <label for="nominal_harian">Tentukan sendiri (Rp)</label>
                    <input id="nominal_harian" name="nominal_harian" type="number" step="100" min="0" value="{{ $budgetNominal }}">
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
            @if(($materiRekomendasi ?? collect())->isNotEmpty() || ($resepRekomendasi ?? collect())->isNotEmpty())
                <div class="card" style="margin-top:1.5rem;">
                    <h3>Untuk usia {{ floor($usiaBulan) }} bulan</h3>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;margin-top:.75rem;">
                        @if($materiRekomendasi->isNotEmpty())
                            <div>
                                <strong style="font-size:.9rem;display:block;margin-bottom:.4rem;">Materi Pilihan</strong>
                                <div style="display:grid;gap:.5rem;">
                                    @foreach($materiRekomendasi as $mr)
                                        <a href="{{ route('materi.show', $mr->slug) }}" style="display:block;padding:.6rem .75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;text-decoration:none;color:inherit;">
                                            <span class="tag">{{ $mr->kategori }}</span>
                                            <div style="font-weight:700;margin-top:.25rem;">{{ $mr->judul }}</div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if($resepRekomendasi->isNotEmpty())
                            <div>
                                <strong style="font-size:.9rem;display:block;margin-bottom:.4rem;">Resep Sesuai Usia</strong>
                                <div style="display:grid;gap:.5rem;">
                                    @foreach($resepRekomendasi as $rr)
                                        <a href="{{ route('katalog-resep.show', $rr->id) }}" style="display:block;padding:.6rem .75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;text-decoration:none;color:inherit;">
                                            <span class="tag">{{ ucfirst($rr->tekstur ?? 'lumat') }}</span>
                                            <div style="font-weight:700;margin-top:.25rem;">{{ $rr->nama }}</div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </div>
</section>
@endif
@endsection

