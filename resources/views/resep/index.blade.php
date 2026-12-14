@extends('layouts.app')

@section('title', 'Resep MPASI - SUAP SEHAT')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>Resep MPASI</h1>
        <p>Menu harian seimbang dari pangan lokal, disusun sesuai usia, status gizi, pantangan alergi, dan batas anggaran keluarga.</p>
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
                        @php
                            $periodeAnggaran = session('anggaran_periode', 'harian');
                            $isMingguan = $periodeAnggaran === 'mingguan';
                            $nilaiInputAnggaran = $isMingguan
                                ? (session('anggaran_nominal_mingguan') ?? ($dataResep['anggaran'] * 7))
                                : $dataResep['anggaran'];
                            $nilaiMinTampil = $isMingguan ? $dataResep['anggaran_minimum'] * 7 : $dataResep['anggaran_minimum'];
                            $satuanPeriode = $isMingguan ? 'per minggu' : 'per hari';
                        @endphp
                        <label for="bd">Anggaran MPASI (Rp)</label>
                        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                            <select name="periode" aria-label="Periode anggaran" style="margin:0;width:auto;">
                                <option value="harian" {{ ! $isMingguan ? 'selected' : '' }}>Per Hari</option>
                                <option value="mingguan" {{ $isMingguan ? 'selected' : '' }}>Per Minggu</option>
                            </select>
                            <input id="bd" name="nominal_harian" type="number" step="100" min="0" value="{{ $nilaiInputAnggaran }}" style="margin:0;flex:1;min-width:120px;">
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
                    @php
                        $totalBelanjaWarung = (int) ($dataResep['belanja_warung']['total_belanja_warung'] ?? 0);
                        $belanjaMasukAnggaran = $totalBelanjaWarung <= (int) $dataResep['anggaran'];
                    @endphp
                    <div style="margin:.8rem 0;padding:.85rem 1rem;background:var(--s);border-radius:14px;">
                        <p style="margin:0;font-size:.95rem;">
                            <b>Total Nilai Porsi Menu: Rp {{ number_format($dataResep['total_biaya'], 0, ',', '.') }}</b> dari anggaran <b>Rp {{ number_format($dataResep['anggaran'], 0, ',', '.') }}</b>.
                            <span style="color:var(--g);font-weight:700;">&#10003; Menu masuk anggaran keluarga.</span>
                        </p>
                        @if($totalBelanjaWarung > 0)
                            <p style="margin:.45rem 0 0;font-size:.9rem;">
                                <b>Estimasi Belanja Warung: Rp {{ number_format($totalBelanjaWarung, 0, ',', '.') }}</b>
                                @if($belanjaMasukAnggaran)
                                    <span style="color:var(--g);font-weight:700;">&#10003; Cukup dengan uang belanja Rp {{ number_format($dataResep['anggaran'], 0, ',', '.') }}.</span>
                                @else
                                    <span style="color:#b45309;font-weight:700;">&#9888; Melebihi uang belanja Rp {{ number_format($dataResep['anggaran'], 0, ',', '.') }} (karena satuan beli minimal di warung; sisa bahan bisa untuk hari berikutnya).</span>
                                @endif
                            </p>
                        @endif
                    </div>
                @endif

                @if(!($dataResep['syarat_gizi_terpenuhi'] ?? true))
                    <div class="warn" role="alert" style="margin:.8rem 0;">
                        <b>Perhatian: menu ini belum memenuhi syarat kecukupan gizi harian.</b><br>
                        Tidak ada kombinasi resep yang sekaligus mencapai energi {{ config('gizi.heuristik.energi_persen_min') }}–{{ config('gizi.heuristik.energi_persen_max') }}% target MP-ASI
                        dan minimal {{ config('gizi.mdd_min_kelompok') }} kelompok pangan WHO.
                        Menu ini sekarang: energi {{ $dataResep['gizi']['persen_target_energi'] ?? '-' }}% target, {{ $dataResep['gizi']['skor_keragaman'] ?? 0 }}/8 kelompok.
                        Pertimbangkan menambah selingan (buah, telur, kacang-kacangan) atau konsultasi ke Posyandu/Puskesmas.
                    </div>
                @endif
            </div>

            @if(session('reaksi_alert'))
                @php
                    $ra = session('reaksi_alert');
                @endphp
                <div class="card" style="margin-top:1rem;border-left:5px solid {{ $ra['tingkat'] === 'darurat' ? 'var(--r)' : 'var(--y)' }};background:{{ $ra['tingkat'] === 'darurat' ? '#fef2f2' : '#fffbeb' }};">
                    <strong>{{ $ra['tingkat'] === 'darurat' ? 'Perhatian Segera' : 'Catatan Reaksi' }}:</strong>
                    <p style="margin:.35rem 0 0;">{{ $ra['pesan'] }}</p>
                </div>
            @endif

            @if(!empty($panduanAman) && $panduanAman->isNotEmpty())
                <details class="card" style="margin-top:1rem;">
                    <summary style="cursor:pointer;font-weight:700;color:var(--d);">Tips Aman Hari Ini ({{ $panduanAman->count() }} panduan)</summary>
                    <div style="display:grid;gap:.75rem;margin-top:.85rem;">
                        @foreach($panduanAman as $p)
                            <div style="padding:.75rem .9rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
                                <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:center;">
                                    <strong>{{ $p->judul }}</strong>
                                    <span class="tag">{{ $p->referensi_id }}</span>
                                </div>
                                <p style="margin:.35rem 0 0;font-size:.88rem;color:var(--tx);">{{ $p->isi }}</p>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif

            @php
                $belanjaMingguanTotal = (int) ($rencanaMingguan['belanja_mingguan']['total_belanja_warung'] ?? 0);
                $mingguanMelebihiAnggaran = $isMingguan && !empty($rencanaMingguan['tersedia']) && $belanjaMingguanTotal > (int) $nilaiInputAnggaran;
            @endphp

            @if($mingguanMelebihiAnggaran)
                <div class="warn" role="alert" style="margin-top:1.25rem;">
                    <strong>Anggaran mingguan belum mencukupi estimasi belanja warung 7 hari.</strong><br>
                    Anggaran Anda: <b>Rp {{ number_format($nilaiInputAnggaran, 0, ',', '.') }}/minggu</b>,
                    sedangkan estimasi belanja warung 7 hari paling hemat: <b>Rp {{ number_format($belanjaMingguanTotal, 0, ',', '.') }}</b>.
                    Silakan naikkan anggaran mingguan Anda agar rekomendasi menu dapat ditampilkan.
                </div>
            @elseif(! ($dataResep['anggaran_terlalu_kecil'] ?? false))
            @if($level !== 'merah')
                <div style="display:flex;gap:.5rem;margin-top:1.25rem;" role="tablist" aria-label="Pilih Tampilan Rencana">
                    <button type="button" id="tabBtnHariIni" class="btn sm" onclick="switchResepTab('hari_ini')" role="tab" aria-selected="true">Hari Ini</button>
                    <button type="button" id="tabBtn7Hari" class="btn o sm" onclick="switchResepTab('tujuh_hari')" role="tab" aria-selected="false">7 Hari</button>
                </div>
            @endif

            <div id="panelHariIni">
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
            <div id="recipeBookContainer" class="no-js" tabindex="0" aria-label="Buku Resep MPASI">
                <div id="resepFlipBook">
                    @foreach($dataResep['menu'] as $idx => $r)
                        @php
                            $langkahItems = array_values(array_filter(array_map('trim', explode('.', $r['langkah']))));
                            $bahanChunks = array_chunk($r['bahan'] ?? [], 5);
                            if (empty($bahanChunks)) {
                                $bahanChunks = [[]];
                            }
                            $langkahChunks = array_chunk($langkahItems, 4);
                            if (empty($langkahChunks)) {
                                $langkahChunks = [[]];
                            }
                            $spreadCount = max(count($bahanChunks), count($langkahChunks));
                        @endphp

                        @for($s = 0; $s < $spreadCount; $s++)
                            <div class="stf-page book-page left" data-menu-tab="{{ $idx }}">
                                <div>
                                    <div class="book-header">
                                        <div>
                                            <span class="tag {{ $r['hewani'] ? 'h' : '' }}">{{ $r['hewani'] ? 'Hewani' : 'Nabati' }}</span>
                                            <span class="tag">{{ $waktuMakan[$idx] ?? 'Makan' }}</span>
                                            @if($s > 0)
                                                <span class="tag">lanjutan</span>
                                            @endif
                                        </div>
                                        <span class="book-page-num">Hal. {{ $idx + 1 }} / {{ $totalHalaman }}</span>
                                    </div>

                                    <h3 class="book-title">{{ $r['nama'] }} @if($s > 0)<small style="font-weight:400;color:var(--mu);">(lanjutan)</small>@endif</h3>

                                    @if($s === 0)
                                        <div class="book-meta">
                                            <span>Rp {{ number_format($r['biaya'], 0, ',', '.') }} / porsi</span>
                                            <span>&plusmn; {{ number_format($r['gizi']['energi'] ?? 0, 0, ',', '.') }} kkal</span>
                                            <span>{{ explode(':', $dataResep['tekstur'])[0] }}</span>
                                        </div>
                                    @endif

                                    <b style="font-size:.9rem;display:block;margin-bottom:.5rem;">Bahan &amp; Takaran Porsi:</b>
                                    @if(!empty($bahanChunks[$s]))
                                        <ul class="book-ing-list">
                                            @foreach($bahanChunks[$s] as $b)
                                                <li>
                                                    <div>
                                                        <strong>{{ $b['nama'] }}</strong>: {{ $b['gram'] }} gram
                                                        @if(!empty($b['urt']))
                                                            <span class="book-ing-urt">Takaran dapur: {{ $b['urt'] }}</span>
                                                        @endif
                                                    </div>
                                                    <small style="color:var(--mu);white-space:nowrap;">Rp {{ number_format($b['biaya'], 0, ',', '.') }}</small>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p style="font-size:.86rem;color:var(--mu);">Lihat bahan pada halaman sebelumnya.</p>
                                    @endif
                                </div>

                                @if($s === 0)
                                    <div style="margin-top:1rem;font-size:.82rem;color:var(--mu);">
                                        Takaran porsi disesuaikan untuk usia {{ floor($usiaBulan) }} bulan.
                                    </div>
                                @endif
                            </div>

                            <div class="stf-page book-page right" data-menu-tab="{{ $idx }}">
                                <div>
                                    <div class="book-header">
                                        <span class="book-page-num">Cara Mengolah @if($s > 0)(lanjutan)@endif</span>
                                        <span class="book-page-num">{{ $waktuMakan[$idx] ?? 'Makan' }}</span>
                                    </div>

                                    @if(!empty($langkahChunks[$s]))
                                        <ol class="book-steps" start="{{ ($s * 4) + 1 }}">
                                            @foreach($langkahChunks[$s] as $step)
                                                <li>{{ $step }}.</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        <p style="font-size:.86rem;color:var(--mu);">Ikuti langkah pengolahan pada halaman sebelumnya.</p>
                                    @endif

                                    @if($s === 0)
                                        <div class="book-tip">
                                            <b>Panduan Tekstur:</b> {{ $dataResep['tekstur'] }}.
                                            @if(!empty($referensiR9))
                                                <div style="margin-top:.35rem;font-size:.8rem;color:var(--mu);">
                                                    Acuan usia (R9): {{ $referensiR9['frekuensi'] }}, porsi {{ $referensiR9['porsi'] }}.
                                                </div>
                                            @endif
                                        </div>

                                        @php
                                            $adaTelur = collect($r['bahan'] ?? [])->contains(fn ($b) => !empty($b['mengandung_telur']));
                                            $adaKacangUtuh = collect($r['bahan'] ?? [])->contains(fn ($b) => !empty($b['mengandung_kacang_utuh']));
                                            $waktuKey = ['pagi', 'siang', 'malam'][$idx] ?? 'pagi';
                                        @endphp
                                        @if($adaTelur)
                                            <div style="margin-top:.5rem;padding:.45rem .65rem;background:#fefce8;border:1px solid #fde047;border-radius:8px;font-size:.8rem;">
                                                <strong>Catatan Telur (R8):</strong> Pastikan telur matang sempurna.
                                            </div>
                                        @endif
                                        @if($adaKacangUtuh)
                                            <div style="margin-top:.5rem;padding:.45rem .65rem;background:#fefce8;border:1px solid #fde047;border-radius:8px;font-size:.8rem;">
                                                <strong>Catatan Keselamatan (R10):</strong> Haluskan kacang atau campur ke makanan.
                                            </div>
                                        @endif

                                        <form action="{{ route('food-logs.store') }}" method="POST" style="margin-top:.75rem;padding-top:.65rem;border-top:1px dashed #cbd5e1;">
                                            @csrf
                                            <input type="hidden" name="child_id" value="{{ $child->id }}">
                                            <input type="hidden" name="waktu_makan" value="{{ $waktuKey }}">
                                            <input type="hidden" name="recipe_id" value="{{ $r['id'] }}">
                                            <div style="font-size:.8rem;font-weight:700;margin-bottom:.35rem;">Sudah dimasak? Catat porsi:</div>
                                            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.3rem;">
                                                <button type="submit" name="porsi_habis" value="habis" class="btn sm" style="padding:.4rem .25rem;font-size:.76rem;">Habis</button>
                                                <button type="submit" name="porsi_habis" value="setengah" class="btn o sm" style="padding:.4rem .25rem;font-size:.76rem;">Setengah</button>
                                                <button type="submit" name="porsi_habis" value="sedikit" class="btn o sm" style="padding:.4rem .25rem;font-size:.76rem;">Sedikit</button>
                                                <button type="submit" name="porsi_habis" value="menolak" class="btn o sm" style="padding:.4rem .25rem;font-size:.76rem;">Menolak</button>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endfor
                    @endforeach

                    @if(!empty($dataResep['gizi']))
                        @php
                            $gizi = $dataResep['gizi'];
                        @endphp
                        <div class="stf-page book-page" data-menu-tab="gizi">
                            <div>
                                <div class="book-header">
                                    <span class="tag h">Ringkasan Gizi Hari Ini</span>
                                    <span class="book-page-num">Perkiraan</span>
                                </div>
                                <h3 class="book-title">Ringkasan Gizi Hari Ini</h3>

                                @if(!empty($gizi['persen_akg']))
                                    <p style="font-size:.8rem;color:var(--mu);margin:.25rem 0 0;">
                                        Persen AKG di bawah adalah <strong>kontribusi MP-ASI terhadap AKG (ASI ikut menyumbang)</strong>.
                                        AKG adalah kebutuhan total sehari; sisanya dipenuhi dari ASI atau susu, jadi angka di bawah 100% belum tentu berarti kurang.
                                    </p>
                                @endif

                                <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:.5rem;margin:.65rem 0;">
                                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.5rem .65rem;">
                                        <small style="color:var(--mu);display:block;">Energi</small>
                                        <strong>{{ number_format($gizi['energi'], 0, ',', '.') }} kkal</strong>
                                    </div>
                                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.5rem .65rem;">
                                        <small style="color:var(--mu);display:block;">Protein</small>
                                        <strong>{{ number_format($gizi['protein'], 1, ',', '.') }} g</strong>
                                        @if(!empty($gizi['persen_akg']))
                                            <small style="color:var(--mu);display:block;">MP-ASI: {{ $gizi['persen_akg']['protein'] }}% AKG</small>
                                        @endif
                                    </div>
                                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.5rem .65rem;">
                                        <small style="color:var(--mu);display:block;">Zat Besi</small>
                                        <strong>{{ number_format($gizi['zat_besi'], 1, ',', '.') }} mg</strong>
                                        @if(!empty($gizi['persen_akg']))
                                            <small style="color:var(--mu);display:block;">MP-ASI: {{ $gizi['persen_akg']['zat_besi'] }}% AKG</small>
                                        @endif
                                    </div>
                                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.5rem .65rem;">
                                        <small style="color:var(--mu);display:block;">Seng</small>
                                        <strong>{{ number_format($gizi['seng'], 1, ',', '.') }} mg</strong>
                                        @if(!empty($gizi['persen_akg']))
                                            <small style="color:var(--mu);display:block;">MP-ASI: {{ $gizi['persen_akg']['seng'] }}% AKG</small>
                                        @endif
                                    </div>
                                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.5rem .65rem;">
                                        <small style="color:var(--mu);display:block;">Vitamin A</small>
                                        <strong>{{ number_format($gizi['vitamin_a'] ?? 0, 0, ',', '.') }} mcg RE</strong>
                                        @if(!empty($gizi['persen_akg']['vitamin_a']))
                                            <small style="color:var(--mu);display:block;">MP-ASI: {{ $gizi['persen_akg']['vitamin_a'] }}% AKG</small>
                                        @endif
                                    </div>
                                </div>

                                @if($gizi['target_energi_mpasi'] !== null)
                                    <p style="font-size:.86rem;margin:.5rem 0;">
                                        Perkiraan dari menu hari ini: <strong>{{ number_format($gizi['energi'], 0, ',', '.') }} kkal</strong> dari kebutuhan tambahan sekitar <strong>{{ $gizi['target_energi_mpasi'] }} kkal/hari</strong> (di luar ASI).
                                    </p>
                                @endif

                                <p style="font-size:.86rem;margin:.5rem 0 .25rem;">
                                    <strong>Keragaman: {{ $gizi['skor_keragaman'] }} dari 8 kelompok pangan</strong> (target minimal 5).
                                </p>
                                <div style="font-size:.8rem;color:var(--mu);margin-bottom:.4rem;">
                                    <div>Sudah ada: {{ !empty($gizi['kelompok_ada']) ? implode(', ', array_map(fn ($k) => \App\Support\Gizi::kelompokLabel($k), $gizi['kelompok_ada'])) : '-' }}</div>
                                    @if(!empty($gizi['kelompok_belum']))
                                        <div>Belum ada: {{ implode(', ', array_map(fn ($k) => \App\Support\Gizi::kelompokLabel($k), $gizi['kelompok_belum'])) }}</div>
                                    @endif
                                </div>

                                @if($gizi['skor_keragaman'] < 5 || !$gizi['flag_pangan_hewani'])
                                    <div class="book-tip" style="margin-top:.5rem;">
                                        Coba tambahkan telur, ikan, atau daging agar keragaman dan asupan hewani semakin baik.
                                    </div>
                                @endif
                            </div>

                            <div style="font-size:.78rem;color:var(--mu);margin-top:.5rem;">
                                Perkiraan berdasarkan data pangan TKPI; ASI ikut memenuhi kebutuhan anak.
                            </div>
                        </div>
                    @endif

                    @if(!empty($dataResep['belanja_warung']['items']))
                        @php
                            $belanjaChunks = array_chunk($dataResep['belanja_warung']['items'], 8);
                        @endphp
                        @foreach($belanjaChunks as $bIdx => $bChunk)
                            <div class="stf-page book-page" data-menu-tab="belanja">
                                <div>
                                    <div class="book-header">
                                        <span class="tag">Belanja ke Warung</span>
                                        <span class="book-page-num">{{ $bIdx > 0 ? 'lanjutan' : 'Estimasi: Rp ' . number_format($dataResep['belanja_warung']['total_belanja_warung'], 0, ',', '.') }}</span>
                                    </div>
                                    <h3 class="book-title">Belanja di Warung Hari Ini @if($bIdx > 0)<small style="font-weight:400;color:var(--mu);">(lanjutan)</small>@endif</h3>
                                    <ul class="book-ing-list">
                                        @foreach($bChunk as $item)
                                            <li>
                                                <div>
                                                    <strong>{{ $item['nama'] }}</strong>
                                                    <span class="book-ing-urt">{{ $item['catatan'] ?? ($item['label_beli'] ?? '') }}</span>
                                                </div>
                                                <small style="color:var(--mu);white-space:nowrap;">
                                                    {{ $item['stok_dapur'] ? 'Stok dapur' : 'Rp ' . number_format($item['estimasi_harga'], 0, ',', '.') }}
                                                </small>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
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
                                        <input type="checkbox" class="belanja-harian-cb" data-item="{{ $item['nama'] }}">
                                        <span>
                                            <span class="shop-row-title">
                                                {{ $item['nama'] }}
                                                <span class="shop-unit">{{ $item['saran_beli'] }}</span>
                                            </span>
                                            <small class="shop-row-sub">Pakai {{ $item['total_gram'] }} g &middot; {{ $item['catatan_sisa'] }}</small>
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

                    <div style="display:flex;justify-content:flex-end;align-items:center;gap:.5rem;margin-top:1rem;">
                        <span id="belanjaHarianStatus" style="font-size:.82rem;color:var(--g);font-weight:600;display:none;">Tersimpan</span>
                        <button type="button" id="btnEditBelanjaHarian" class="btn o sm" style="display:none;">Edit</button>
                        <button type="button" id="btnSimpanBelanjaHarian" class="btn sm">Simpan</button>
                    </div>
                </div>
                <script>
                    (function () {
                        const key = 'suapsehat_belanja_harian_{{ $child->id }}_{{ now()->toDateString() }}';
                        const cbs = Array.from(document.querySelectorAll('.belanja-harian-cb'));
                        const btnSimpan = document.getElementById('btnSimpanBelanjaHarian');
                        const btnEdit = document.getElementById('btnEditBelanjaHarian');
                        const statusEl = document.getElementById('belanjaHarianStatus');
                        if (!cbs.length || !btnSimpan || !btnEdit) return;

                        function setLocked(locked) {
                            cbs.forEach(cb => { cb.disabled = locked; });
                            btnSimpan.style.display = locked ? 'none' : 'inline-flex';
                            btnEdit.style.display = locked ? 'inline-flex' : 'none';
                            if (statusEl) statusEl.style.display = locked ? 'inline' : 'none';
                        }

                        try {
                            const saved = JSON.parse(localStorage.getItem(key) || 'null');
                            if (saved && Array.isArray(saved.checked)) {
                                cbs.forEach(cb => { cb.checked = saved.checked.includes(cb.dataset.item); });
                                if (saved.locked) setLocked(true);
                            }
                        } catch (e) {}

                        btnSimpan.addEventListener('click', function () {
                            const checked = cbs.filter(cb => cb.checked).map(cb => cb.dataset.item);
                            localStorage.setItem(key, JSON.stringify({ checked, locked: true }));
                            setLocked(true);
                        });

                        btnEdit.addEventListener('click', function () {
                            const checked = cbs.filter(cb => cb.checked).map(cb => cb.dataset.item);
                            localStorage.setItem(key, JSON.stringify({ checked, locked: false }));
                            setLocked(false);
                        });
                    })();
                </script>
            @endif
            @endif

            {{-- Catatan Makan & Skor Keragaman Aktual Hari Ini --}}
            <div class="card" style="margin-top:1.5rem;">
                <h3>Catatan Makan Hari Ini</h3>
                <p style="font-size:.9rem;margin:.25rem 0 .75rem;">
                    Skor keragaman aktual hari ini: <strong>{{ $skorAktualHariIni['skor'] ?? 0 }} dari 8 kelompok pangan</strong>.
                    @if(!empty($ringkasanMingguan))
                        <span style="color:var(--mu);">
                            (7 hari terakhir: {{ $ringkasanMingguan['hari_dengan_hewani'] }} hari dengan pangan hewani, rata-rata skor {{ $ringkasanMingguan['rata_skor_keragaman'] }}/8)
                        </span>
                    @endif
                </p>

                <details>
                    <summary style="cursor:pointer;font-weight:600;color:var(--d);">+ Catat Makanan di Luar Rencana / Reaksi</summary>
                    <form action="{{ route('food-logs.store') }}" method="POST" style="margin-top:.85rem;display:grid;gap:.65rem;">
                        @csrf
                        <input type="hidden" name="child_id" value="{{ $child->id }}">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.5rem;">
                            <div>
                                <label for="fl_waktu">Waktu Makan</label>
                                <select id="fl_waktu" name="waktu_makan">
                                    <option value="pagi">Pagi</option>
                                    <option value="siang">Siang</option>
                                    <option value="malam">Malam</option>
                                    <option value="selingan">Selingan</option>
                                </select>
                            </div>
                            <div>
                                <label for="fl_porsi">Porsi Habis</label>
                                <select id="fl_porsi" name="porsi_habis">
                                    <option value="habis">Habis</option>
                                    <option value="setengah">Setengah</option>
                                    <option value="sedikit">Sedikit</option>
                                    <option value="menolak">Menolak</option>
                                </select>
                            </div>
                            <div>
                                <label for="fl_reaksi">Reaksi (bila ada)</label>
                                <select id="fl_reaksi" name="reaksi">
                                    <option value="tidak_ada">Tidak ada</option>
                                    <option value="ruam">Ruam</option>
                                    <option value="muntah">Muntah</option>
                                    <option value="diare">Diare</option>
                                    <option value="bengkak">Bengkak</option>
                                    <option value="sesak">Sesak</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="fl_desk">Makanan / Deskripsi</label>
                            <input id="fl_desk" type="text" name="deskripsi_bebas" placeholder="Misal: Pisang lumat atau bubur kacang hijau">
                        </div>
                        <div>
                            <label>Kelompok Pangan WHO (pilih yang sesuai)</label>
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.5rem .75rem;margin-top:.35rem;">
                                @foreach(config('gizi.kelompok_who', []) as $kKey => $kLabel)
                                    @if($kKey !== 'asi')
                                        <label style="font-size:.84rem;display:flex;align-items:flex-start;gap:.45rem;font-weight:400;margin:0;cursor:pointer;">
                                            <input type="checkbox" name="kelompok_manual[]" value="{{ $kKey }}" style="width:auto;margin:.2rem 0 0;flex-shrink:0;">
                                            <span>{{ $kLabel }}</span>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label for="fl_catatan">Catatan (maks 300 karakter)</label>
                            <input id="fl_catatan" type="text" name="catatan" maxlength="300" placeholder="Opsional">
                        </div>
                        <button type="submit" class="btn sm" style="justify-self:start;">Simpan Catatan Makan</button>
                    </form>
                </details>

                @php
                    $riwayatMakan = $child->foodLogs()->with('recipe')->orderByDesc('tanggal')->orderByDesc('id')->limit(15)->get();
                @endphp
                <details style="margin-top:.75rem;">
                    <summary style="cursor:pointer;font-weight:600;color:var(--d);">Riwayat Catatan Makan ({{ $riwayatMakan->count() }})</summary>
                    @if($riwayatMakan->isEmpty())
                        <p style="font-size:.88rem;color:var(--mu);margin:.5rem 0 0;">Belum ada riwayat catatan makan.</p>
                    @else
                        <div style="display:grid;gap:.5rem;margin-top:.75rem;">
                            @foreach($riwayatMakan as $log)
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;padding:.6rem .85rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:.86rem;">
                                    <div>
                                        <strong>{{ $log->recipe?->nama ?? $log->deskripsi_bebas ?? 'Makanan' }}</strong>
                                        <span class="tag">{{ ucfirst($log->waktu_makan) }}</span>
                                        <span class="tag">{{ ucfirst($log->porsi_habis) }}</span>
                                        @if($log->reaksi && $log->reaksi !== 'tidak_ada')
                                            <span class="tag" style="background:#fee2e2;color:#991b1b;">Reaksi: {{ ucfirst($log->reaksi) }}</span>
                                        @endif
                                        @if($log->catatan)
                                            <div style="color:var(--mu);margin-top:.2rem;">{{ $log->catatan }}</div>
                                        @endif
                                    </div>
                                    <span style="color:var(--mu);font-size:.82rem;">{{ \Carbon\Carbon::parse($log->tanggal)->format('d/m/Y') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </details>
            </div>
            </div> {{-- end #panelHariIni --}}

            @if($level !== 'merah' && !empty($rencanaMingguan['tersedia']) && !$dataResep['anggaran_terlalu_kecil'] && $dataResep['masuk_anggaran'])
                @php
                    $belanjaMingguanTotal = (int) ($rencanaMingguan['belanja_mingguan']['total_belanja_warung'] ?? 0);
                    $mingguanMelebihiAnggaran = $isMingguan && $belanjaMingguanTotal > (int) $nilaiInputAnggaran;
                @endphp
                <div id="panel7Hari" style="display:none;margin-top:1.25rem;">
                    @if($mingguanMelebihiAnggaran)
                        <div class="warn" role="alert">
                            <strong>Anggaran mingguan belum mencukupi estimasi belanja warung 7 hari.</strong><br>
                            Anggaran Anda: <b>Rp {{ number_format($nilaiInputAnggaran, 0, ',', '.') }}/minggu</b>,
                            sedangkan estimasi belanja warung 7 hari paling hemat: <b>Rp {{ number_format($belanjaMingguanTotal, 0, ',', '.') }}</b>.
                            Silakan naikkan anggaran mingguan Anda agar rencana menu 7 hari dapat ditampilkan.
                        </div>
                    @else
                    <div class="card">
                        <h2>Rencana Menu 7 Hari</h2>
                        <p style="font-size:.9rem;color:var(--mu);">
                            Rata-rata skor keragaman: <strong>{{ $rencanaMingguan['rata_skor_keragaman'] }}/8</strong>
                            &middot; Hari mencapai minimal 5 kelompok: <strong>{{ $rencanaMingguan['hari_mencapai_5_kelompok'] }} dari 7 hari</strong>.
                        </p>

                        <div id="resep7HariFlipBook" style="margin-top:1rem;">
                            @foreach($rencanaMingguan['hari'] as $hari)
                                <div class="stf-page book-page left">
                                    <div>
                                        <div class="book-header">
                                            <span class="tag {{ ($hari['gizi']['skor_keragaman'] ?? 0) >= 5 ? 'h' : '' }}">
                                                {{ $hari['gizi']['skor_keragaman'] ?? 0 }}/8 kelompok
                                            </span>
                                            <span class="book-page-num">
                                                @if($hari['hari_ke'] === 1)
                                                    <strong style="color:var(--g);">Hari Ini</strong> &middot;
                                                @endif
                                                {{ today()->addDays($hari['hari_ke'] - 1)->format('d M Y') }} (Hari ke-{{ $hari['hari_ke'] }}/7)
                                            </span>
                                        </div>
                                        <h3 class="book-title">Menu Hari ke-{{ $hari['hari_ke'] }}</h3>
                                        <div class="book-meta">
                                            <span>Perkiraan {{ number_format($hari['gizi']['energi'] ?? 0, 0, ',', '.') }} kkal</span>
                                            <span>Rp {{ number_format($hari['total_biaya'], 0, ',', '.') }}</span>
                                        </div>
                                        @if(!($hari['syarat_gizi_terpenuhi'] ?? true))
                                            <div style="color:var(--y);font-size:.82rem;font-weight:700;margin-bottom:.5rem;">
                                                Belum memenuhi syarat energi dan {{ config('gizi.mdd_min_kelompok') }} kelompok pangan
                                            </div>
                                        @endif
                                        @if($hari['melebihi_anggaran'])
                                            <div style="color:var(--r);font-size:.82rem;font-weight:700;margin-bottom:.5rem;">
                                                Melebihi anggaran harian
                                            </div>
                                        @endif
                                        <ul class="book-ing-list">
                                            @foreach($hari['menu'] as $mIdx => $m)
                                                <li>
                                                    <div>
                                                        <strong>{{ ['Makan Pagi', 'Makan Siang', 'Makan Malam'][$mIdx] ?? 'Menu' }}:</strong>
                                                        <div>{{ $m['nama'] }}</div>
                                                    </div>
                                                    <small style="color:var(--mu);white-space:nowrap;">Rp {{ number_format($m['biaya'] ?? 0, 0, ',', '.') }}</small>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <div style="display:flex;gap:.4rem;margin-top:.75rem;flex-wrap:wrap;">
                                        <a href="{{ route('resep.index', ['rotasi' => $rotasi + $hari['hari_ke']]) }}" class="btn o sm">Ganti menu hari ini</a>
                                        <button type="button" class="btn sm" onclick="switchResepTab('hari_ini')">Buka di buku</button>
                                    </div>
                                </div>
                            @endforeach

                        </div>

                        @if(!empty($rencanaMingguan['belanja_mingguan']['items']))
                            @php
                                $bahanSegarMingguan = array_filter($rencanaMingguan['belanja_mingguan']['items'], fn ($i) => ! ($i['stok_dapur'] ?? false));
                                $stokDapurMingguan = array_filter($rencanaMingguan['belanja_mingguan']['items'], fn ($i) => ($i['stok_dapur'] ?? false));
                            @endphp
                            <div class="shop-card" style="margin-top:1.5rem;">
                                <div class="shop-head">
                                    <div class="shop-head-left">
                                        <div class="shop-blob" aria-hidden="true">
                                            <svg viewBox="0 0 24 24">
                                                <path d="M6 10h12l-1.2 9H7.2L6 10Z"/>
                                                <path d="M9 10V7a3 3 0 0 1 6 0v3"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 style="font-size:1.35rem;">Belanja di Warung Mingguan</h3>
                                            <p style="margin:.15rem 0 0;font-size:.88rem;color:var(--mu);">
                                                Satuan eceran untuk rencana 7 hari. Centang bahan yang sudah dibeli.
                                            </p>
                                        </div>
                                    </div>
                                    <div class="shop-total">
                                        <small>Estimasi Uang Belanja</small>
                                        <big>Rp {{ number_format($rencanaMingguan['belanja_mingguan']['total_belanja_warung'], 0, ',', '.') }}</big>
                                    </div>
                                </div>

                                @if(count($bahanSegarMingguan) > 0)
                                    <div class="shop-list">
                                        @foreach($bahanSegarMingguan as $item)
                                            <label class="shop-row">
                                                <span class="shop-row-main">
                                                    <input type="checkbox">
                                                    <span>
                                                        <span class="shop-row-title">
                                                            {{ $item['nama'] }}
                                                            <span class="shop-unit">{{ $item['label_beli'] ?? (($item['total_gram'] ?? 0) . ' g') }}</span>
                                                        </span>
                                                        <small class="shop-row-sub">Pakai {{ $item['total_gram'] ?? 0 }} g</small>
                                                    </span>
                                                </span>
                                                <span class="shop-price">Rp {{ number_format($item['estimasi_harga'], 0, ',', '.') }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif

                                @if(count($stokDapurMingguan) > 0)
                                    <div class="shop-pantry">
                                        <b>Stok Dapur (ambil secukupnya):</b>
                                        @foreach($stokDapurMingguan as $sd)
                                            <span class="shop-pantry-chip">{{ $sd['nama'] }} ({{ $sd['total_gram'] ?? 0 }} g)</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                    @endif
                </div>
            @endif

            <script>
                function switchResepTab(tab) {
                    const pHari = document.getElementById('panelHariIni');
                    const p7 = document.getElementById('panel7Hari');
                    const bHari = document.getElementById('tabBtnHariIni');
                    const b7 = document.getElementById('tabBtn7Hari');
                    if (!pHari || !p7) return;
                    const is7 = (tab === 'tujuh_hari');
                    pHari.style.display = is7 ? 'none' : 'block';
                    p7.style.display = is7 ? 'block' : 'none';
                    if (bHari && b7) {
                        bHari.classList.toggle('o', is7);
                        b7.classList.toggle('o', !is7);
                        bHari.setAttribute('aria-selected', String(!is7));
                        b7.setAttribute('aria-selected', String(is7));
                    }
                    if (is7 && typeof window.mount7HariBook === 'function') {
                        requestAnimationFrame(() => window.mount7HariBook());
                    }
                }
            </script>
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
@vite(['resources/js/resep-buku.js'])
@endsection
