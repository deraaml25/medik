@extends('layouts.app')

@section('title', 'Buku Resep MPASI - SUAP SEHAT')

@section('styles')
    @vite(['resources/js/buku-resep.js'])
@endsection

@section('content')
<section class="hero" style="padding-bottom:1.5rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <div class="buku-topbar">
            <div>
                <h1>Buku Resep MPASI</h1>
                <p>Tampilan buku interaktif menu harian pangan lokal sesuai usia dan kondisi anak.</p>
            </div>
            <div class="buku-actions">
                <a href="{{ route('resep.index', ['rotasi' => $rotasi ?? 0]) }}" class="btn o sm">Mode Daftar</a>
                @if($child && $child->latestMeasurement && $dataResep && $dataResep['bisa_mpasi'] && $dataResep['masuk_anggaran'] && !$dataResep['anggaran_terlalu_kecil'])
                    <a href="{{ route('buku-resep.index', ['rotasi' => ($rotasi ?? 0) + 1, 'hari_ini' => 1]) }}" class="btn sm">Variasi Menu Lain</a>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        @if(!$child || !$child->latestMeasurement)
            <div class="card">
                <h2>Belum Ada Data Pengukuran</h2>
                <p>Silakan isi profil anak dan catat hasil pengukuran pertama agar Buku Resep MPASI dapat disusun sesuai usia dan status gizinya.</p>
                <a href="{{ route('anak.index') }}" class="btn">Isi Data Anak</a>
            </div>
        @else
            @php
                $isRujukan = ($dataResep['mode'] ?? 'rumahan') === 'rujukan';
                $bisaMpasi = (bool) ($dataResep['bisa_mpasi'] ?? false);
                $masukAnggaran = $bisaMpasi && !($dataResep['anggaran_terlalu_kecil'] ?? false) && ($dataResep['masuk_anggaran'] ?? false);
                $waktuMakan = ['Makan Pagi', 'Makan Siang', 'Makan Malam'];
            @endphp

            {{-- Kontrol Navigasi Buku --}}
            <div class="buku-kontrol" role="region" aria-label="Navigasi Halaman Buku">
                <button type="button" id="btnBukuPrev" class="btn o sm">← Sebelumnya</button>
                <span id="bukuIndikator" class="buku-indikator" aria-live="polite">Halaman 1</span>
                <button type="button" id="btnBukuNext" class="btn sm">Berikutnya →</button>
            </div>

            <div class="buku-panggung">
                <div id="bukuKanvas"
                     class="buku-kanvas"
                     data-mode="{{ $dataResep['mode'] ?? 'rumahan' }}"
                     data-start-page-id="{{ !empty($mulaiDiHariIni) ? 'hari-ini' : '' }}">

                    {{-- 1. Sampul Depan --}}
                    <section class="buku-halaman buku-sampul" data-density="hard" data-page-id="sampul-depan">
                        <span class="buku-sampul-badge">SUAP SEHAT · Edisi Harian</span>
                        <svg width="78" height="66" viewBox="0 0 240 200" aria-hidden="true">
                            <path d="M30 100a90 85 0 0 0 180 0z" fill="rgba(255,255,255,.92)"/>
                            <ellipse cx="120" cy="100" rx="90" ry="16" fill="#FCE8B2"/>
                            <ellipse cx="120" cy="100" rx="76" ry="10" fill="#FFC85C"/>
                        </svg>
                        <div>
                            <h2 style="font-size:2rem;margin-bottom:.35rem;">Buku Resep MPASI</h2>
                            <p style="font-size:1.15rem;margin:.2rem 0;font-weight:800;">Untuk {{ $child->nama_panggilan }}</p>
                            <p style="margin:.2rem 0;opacity:.92;">Usia hari ini: {{ floor($usiaBulan) }} bulan</p>
                            <p style="margin:.2rem 0;font-size:.9rem;opacity:.85;">Tanggal: {{ today()->format('d/m/Y') }}</p>
                        </div>
                        <p style="font-size:.82rem;opacity:.85;margin-top:1rem;">
                            Geser, ketuk tepi halaman, atau gunakan tombol Sebelumnya/Berikutnya untuk membuka buku.
                        </p>
                    </section>

                    {{-- 2. Halaman Peringatan Rujukan (PERTAMA setelah sampul jika mode 'rujukan') --}}
                    @if($isRujukan)
                        <section class="buku-halaman" data-page-id="rujukan">
                            <div>
                                <div class="buku-hal-head">
                                    <span>Peringatan Penting</span>
                                    <span>Mode Rujukan</span>
                                </div>
                                <h3>Perlu Pemeriksaan Tenaga Kesehatan</h3>
                                @include('partials.rujukan', ['tampilkanAlasan' => true, 'alasanMerah' => $alasanMerah ?? []])
                                <p style="font-size:.9rem;margin-top:.8rem;">
                                    Menu yang tercantum di buku ini bersifat informasi pendukung sementara sambil menunggu pemeriksaan langsung oleh tenaga kesehatan.
                                </p>
                            </div>
                            <div class="buku-hal-foot">
                                <span>SUAP SEHAT</span>
                                <span>Rujukan Kesehatan</span>
                            </div>
                        </section>
                    @endif

                    {{-- 3. Halaman Ukur Ulang (jika data basi > 45 hari) --}}
                    @if(!empty($dataBasi))
                        <section class="buku-halaman" data-page-id="ukur-ulang">
                            <div>
                                <div class="buku-hal-head">
                                    <span>Pengingat Pengukuran</span>
                                    <span>Posyandu / Puskesmas</span>
                                </div>
                                <h3>Ukur Ulang</h3>
                                <div class="buku-catatan peringatan" role="alert">
                                    <b>Perhatian:</b> Data pengukuran sudah lama ({{ $hariSejakUkur }} hari). Ukur ulang di Posyandu agar status dan rekomendasi akurat.
                                </div>
                                <p style="font-size:.9rem;margin-top:.8rem;">
                                    Pengukuran berat dan panjang/tinggi badan secara rutin setiap bulan membantu memastikan porsi dan tekstur makanan tetap sesuai pertumbuhan si kecil.
                                </p>
                            </div>
                            <div class="buku-hal-foot">
                                <span>Terakhir ukur: {{ $child->latestMeasurement->tanggal->format('d/m/Y') }}</span>
                                <span>Ukur Ulang</span>
                            </div>
                        </section>
                    @endif

                    @if(!$bisaMpasi)
                        {{-- Buku pendek untuk anak < 6 bulan --}}
                        <section class="buku-halaman" data-page-id="asi-eksklusif">
                            <div>
                                <div class="buku-hal-head">
                                    <span>Panduan Usia &lt; 6 Bulan</span>
                                    <span>ASI Eksklusif</span>
                                </div>
                                <h3>Belum Waktunya MPASI</h3>
                                <div class="buku-catatan bahaya">
                                    <b>Usia {{ floor($usiaBulan) }} bulan:</b> {{ $dataResep['pesan'] }}
                                </div>
                                <p style="font-size:.92rem;margin-top:.8rem;">
                                    Konsultasikan ke bidan, dokter anak, atau tenaga kesehatan di Posyandu/Puskesmas untuk pemantauan tumbuh kembang dan persiapan MPASI menjelang usia 6 bulan.
                                </p>
                            </div>
                            <div class="buku-hal-foot">
                                <span>SUAP SEHAT</span>
                                <span>ASI Eksklusif</span>
                            </div>
                        </section>
                    @else
                        {{-- 4. Halaman "Hari Ini" --}}
                        <section class="buku-halaman" data-page-id="hari-ini">
                            <div>
                                <div class="buku-hal-head">
                                    <span>Ringkasan Harian</span>
                                    <span>Hari Ini</span>
                                </div>
                                <h3>Menu Hari Ini ({{ floor($usiaBulan) }} bulan)</h3>
                                <div class="buku-catatan">
                                    <b>Frekuensi:</b> {{ $dataResep['frekuensi'] }}<br>
                                    <b>Tekstur:</b> {{ $dataResep['tekstur'] }}
                                </div>

                                @if($dataResep['anggaran_terlalu_kecil'])
                                    <div class="buku-catatan bahaya" style="margin-top:.7rem;">
                                        <b>Mohon maaf, tidak ada kombinasi menu MP-ASI untuk anggaran Rp {{ number_format($dataResep['anggaran'], 0, ',', '.') }} per hari.</b><br>
                                        Anggaran minimum yang disarankan adalah <b>Rp {{ number_format($dataResep['anggaran_minimum'], 0, ',', '.') }}</b> per hari. Tanyakan program PMT di Puskesmas/Posyandu.
                                    </div>
                                @elseif(!$dataResep['masuk_anggaran'])
                                    <div class="buku-catatan bahaya" style="margin-top:.7rem;">
                                        <b>Variasi ini (Rp {{ number_format($dataResep['total_biaya'], 0, ',', '.') }}) melebihi anggaran Rp {{ number_format($dataResep['anggaran'], 0, ',', '.') }}/hari.</b>
                                    </div>
                                @else
                                    <p style="font-size:.9rem;margin:.7rem 0 .4rem;">
                                        <b>Total Nilai Porsi:</b> Rp {{ number_format($dataResep['total_biaya'], 0, ',', '.') }} dari anggaran <b>Rp {{ number_format($dataResep['anggaran'], 0, ',', '.') }}</b>/hari.
                                    </p>
                                    <ul class="buku-bahan">
                                        @foreach($dataResep['menu'] as $idx => $r)
                                            <li>
                                                <span>
                                                    <span class="buku-label {{ $r['hewani'] ? 'hewani' : 'nabati' }}">{{ $r['hewani'] ? 'Hewani' : 'Nabati' }}</span>
                                                    <b>{{ $waktuMakan[$idx] ?? 'Sajian' }}:</b> {{ $r['nama'] }}
                                                </span>
                                                <span>Rp {{ number_format($r['biaya'], 0, ',', '.') }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                            <div class="buku-hal-foot">
                                <span>Faktor porsi: {{ $dataResep['faktor_porsi'] }}×</span>
                                <span>Hari Ini</span>
                            </div>
                        </section>

                        {{-- 5. Halaman Daftar Isi --}}
                        <section class="buku-halaman" data-page-id="daftar-isi">
                            <div>
                                <div class="buku-hal-head">
                                    <span>Navigasi Cepat</span>
                                    <span>Daftar Isi</span>
                                </div>
                                <h3>Daftar Isi</h3>
                                <ul class="buku-daftar-isi">
                                    <li>
                                        <button type="button" data-lompat-page-id="hari-ini">
                                            <span>Ringkasan Hari Ini &amp; Tekstur</span>
                                            <span>Buka →</span>
                                        </button>
                                    </li>
                                    @if($masukAnggaran)
                                        @foreach($dataResep['menu'] as $idx => $r)
                                            <li>
                                                <button type="button" data-lompat-page-id="resep-{{ $idx }}">
                                                    <span>
                                                        {{ $waktuMakan[$idx] ?? 'Sajian' }}: {{ $r['nama'] }}
                                                        <small style="display:block;font-weight:600;opacity:.8;">{{ $r['hewani'] ? 'Hewani' : 'Nabati' }} · Rp {{ number_format($r['biaya'], 0, ',', '.') }}</small>
                                                    </span>
                                                    <span>Buka →</span>
                                                </button>
                                            </li>
                                        @endforeach
                                        @if(!empty($dataResep['belanja_warung']['items']))
                                            <li>
                                                <button type="button" data-lompat-page-id="belanja-warung">
                                                    <span>Belanja ke Warung (Satuan Nyata)</span>
                                                    <span>Buka →</span>
                                                </button>
                                            </li>
                                        @endif
                                    @endif
                                </ul>
                            </div>
                            <div class="buku-hal-foot">
                                <span>Pilih bagian untuk melompat</span>
                                <span>Daftar Isi</span>
                            </div>
                        </section>

                        {{-- 6. Halaman Resep (Kiri: Bahan & Biaya, Kanan: Langkah & Keselamatan + Lanjutan jika panjang) --}}
                        @if($masukAnggaran)
                            @foreach($dataResep['menu'] as $idx => $r)
                                @php
                                    $waktu = $waktuMakan[$idx] ?? 'Sajian';
                                    $langkahSemua = array_values(array_filter(array_map('trim', preg_split('/\.(?=\s|$)|\n+/', $r['langkah']))));
                                    $potonganLangkah = array_chunk($langkahSemua, 4);
                                    if (empty($potonganLangkah)) {
                                        $potonganLangkah = [[$r['langkah']]];
                                    }
                                @endphp

                                {{-- Halaman Kiri Resep --}}
                                <section class="buku-halaman" data-page-id="resep-{{ $idx }}">
                                    <div>
                                        <div class="buku-hal-head">
                                            <span>{{ $waktu }}</span>
                                            <span class="buku-label {{ $r['hewani'] ? 'hewani' : 'nabati' }}">{{ $r['hewani'] ? 'Hewani' : 'Nabati' }}</span>
                                        </div>
                                        <h3>{{ $r['nama'] }}</h3>
                                        <p style="font-size:.86rem;margin:.2rem 0 .6rem;">
                                            <b>Nilai porsi:</b> Rp {{ number_format($r['biaya'], 0, ',', '.') }} · <b>Faktor usia:</b> {{ $dataResep['faktor_porsi'] }}×
                                        </p>

                                        <b style="font-size:.88rem;">Bahan &amp; Takaran:</b>
                                        <ul class="buku-bahan">
                                            @foreach($r['bahan'] as $b)
                                                <li>
                                                    <span>
                                                        <b>{{ $b['nama'] }}</b>: {{ $b['gram'] }} g
                                                        @if(!empty($b['urt']))
                                                            <span class="buku-urt">{{ $b['urt'] }}</span>
                                                        @endif
                                                    </span>
                                                    <span>Rp {{ number_format($b['biaya'], 0, ',', '.') }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <div class="buku-hal-foot">
                                        <span>{{ $r['hewani'] ? 'Sumber Protein Hewani' : 'Sumber Nabati' }}</span>
                                        <span>{{ $waktu }} · Bahan</span>
                                    </div>
                                </section>

                                {{-- Halaman Kanan (dan Lanjutan jika langkah > 4) --}}
                                @foreach($potonganLangkah as $chunkIdx => $chunk)
                                    <section class="buku-halaman" data-page-id="resep-{{ $idx }}-langkah-{{ $chunkIdx }}">
                                        <div>
                                            <div class="buku-hal-head">
                                                <span>{{ $waktu }}</span>
                                                <span>{{ $chunkIdx === 0 ? 'Cara Mengolah' : 'Cara Mengolah (Lanjutan)' }}</span>
                                            </div>
                                            <h3>{{ $r['nama'] }}</h3>
                                            <ol class="buku-langkah" start="{{ ($chunkIdx * 4) + 1 }}">
                                                @foreach($chunk as $step)
                                                    <li>{{ rtrim($step, '.') }}.</li>
                                                @endforeach
                                            </ol>

                                            @if($chunkIdx === count($potonganLangkah) - 1)
                                                <div class="buku-catatan">
                                                    <b>Tekstur sesuai usia:</b> {{ $dataResep['tekstur'] }}.
                                                </div>

                                                @if($isRujukan)
                                                    <div class="buku-catatan bahaya">
                                                        <b>Catatan Keselamatan:</b> Menu pendukung sementara sambil menunggu pemeriksaan tenaga kesehatan di puskesmas atau Posyandu.
                                                    </div>
                                                @elseif($level === 'kuning')
                                                    <div class="buku-catatan peringatan">
                                                        <b>Catatan Status Kuning:</b> Memuat minimal {{ $dataResep['minimal_hewani'] }} sajian protein hewani dan pantau ke Posyandu.
                                                    </div>
                                                @endif

                                                @if(!empty($dataResep['alergi']))
                                                    <p style="font-size:.8rem;margin:.5rem 0 0;">
                                                        <b>Alergen dikecualikan:</b> {{ implode(', ', $dataResep['alergi']) }}.
                                                    </p>
                                                @endif
                                            @endif
                                        </div>
                                        <div class="buku-hal-foot">
                                            <span>{{ explode(':', $dataResep['tekstur'])[0] }}</span>
                                            <span>{{ $waktu }} · Langkah</span>
                                        </div>
                                    </section>
                                @endforeach
                            @endforeach

                            {{-- 7. Halaman Belanja ke Warung (split otomatis jika > 8 bahan) --}}
                            @if(!empty($dataResep['belanja_warung']['items']))
                                @php
                                    $itemBelanja = $dataResep['belanja_warung']['items'];
                                    $potonganBelanja = array_chunk($itemBelanja, 8);
                                @endphp
                                @foreach($potonganBelanja as $bIdx => $chunkBelanja)
                                    <section class="buku-halaman" data-page-id="{{ $bIdx === 0 ? 'belanja-warung' : 'belanja-warung-' . $bIdx }}">
                                        <div>
                                            <div class="buku-hal-head">
                                                <span>Daftar Belanja</span>
                                                <span>{{ $bIdx === 0 ? 'Belanja ke Warung' : 'Belanja (Lanjutan)' }}</span>
                                            </div>
                                            <h3>Belanja ke Warung</h3>
                                            @if($bIdx === 0)
                                                <p style="font-size:.86rem;margin:0 0 .5rem;">
                                                    <b>Total Estimasi Belanja Segar:</b> Rp {{ number_format($dataResep['belanja_warung']['total_belanja_warung'], 0, ',', '.') }}
                                                </p>
                                            @endif
                                            <ul class="buku-bahan">
                                                @foreach($chunkBelanja as $item)
                                                    <li>
                                                        <span>
                                                            <b>{{ $item['nama'] }}</b> — {{ $item['saran_beli'] }}
                                                            <span class="buku-urt">Pakai {{ $item['total_gram'] }} g · {{ $item['catatan_sisa'] }}</span>
                                                        </span>
                                                        <span>
                                                            @if($item['stok_dapur'])
                                                                Stok dapur
                                                            @else
                                                                Rp {{ number_format($item['estimasi_harga'], 0, ',', '.') }}
                                                            @endif
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        <div class="buku-hal-foot">
                                            <span>Total: Rp {{ number_format($dataResep['belanja_warung']['total_belanja_warung'], 0, ',', '.') }}</span>
                                            <span>Belanja ke Warung</span>
                                        </div>
                                    </section>
                                @endforeach
                            @endif
                        @endif
                    @endif

                    {{-- 8. Sampul Belakang --}}
                    <section class="buku-halaman buku-sampul" data-density="hard" data-page-id="sampul-belakang">
                        <span class="buku-sampul-badge">Catatan Penting</span>
                        <h3 style="font-size:1.5rem;">SUAP SEHAT</h3>
                        <p style="max-width:30ch;font-size:.95rem;">
                            Pendukung keputusan, bukan diagnosis. Konsultasikan ke tenaga kesehatan untuk keputusan medis.
                        </p>
                        <p style="font-size:.82rem;opacity:.85;">
                            Data referensi pertumbuhan: WHO Child Growth Standards &amp; Permenkes No. 2 Tahun 2020.
                        </p>
                    </section>
                </div>
            </div>

            <p class="buku-bantuan-keyboard foot" style="padding:.5rem 0;">
                Tips keyboard: tekan panah kiri/kanan untuk membalik halaman, Home untuk ke sampul depan, End untuk ke sampul belakang.
            </p>
        @endif
    </div>
</section>
@endsection
