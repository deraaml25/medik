@extends('layouts.app')

@section('title', 'Data Anak & Riwayat Pengukuran - SUAP SEHAT')

@section('content')
<section class="hero hero-interactive" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <div>
            <a href="{{ route('dashboard') }}" class="back-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
                Kembali ke Dashboard
            </a>
        </div>
        <h1>Data Anak & Pengukuran</h1>
        <p>Lengkapi profil si kecil untuk pemantauan kurva pertumbuhan dan penyesuaian menu MP-ASI.</p>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <div class="grid g2">
            {{-- Form Profil Anak --}}
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;">
                    <h2>Profil Anak</h2>
                    @if($child)
                        @php
                            $usiaSekarang = (new \App\Services\ZScoreService())->hitungUsiaBulan($child->tanggal_lahir->format('Y-m-d'), today()->format('Y-m-d'));
                        @endphp
                        <span class="tag h">Usia {{ floor($usiaSekarang) }} bulan ({{ round($usiaSekarang, 1) }} bln)</span>
                    @endif
                </div>
                <form action="{{ route('anak.store') }}" method="POST" id="formProfil">
                    @csrf
                    <label for="nm">Nama Panggilan</label>
                    <input id="nm" name="nama_panggilan" value="{{ old('nama_panggilan', $child->nama_panggilan ?? '') }}" required>

                    <label for="dob">Tanggal Lahir</label>
                    <input id="dob" name="tanggal_lahir" type="date" max="{{ date('Y-m-d') }}" value="{{ old('tanggal_lahir', $child && $child->tanggal_lahir ? $child->tanggal_lahir->format('Y-m-d') : '') }}" required>

                    <label>Jenis Kelamin</label>
                    <div class="gb" style="margin-bottom:.8rem">
                        @php
                            $curG = old('jenis_kelamin', $child->jenis_kelamin ?? null);
                        @endphp
                        <input type="radio" name="jenis_kelamin" id="radioP" value="P" {{ $curG === 'P' ? 'checked' : '' }} onchange="switchTheme('g')" required>
                        <label for="radioP" class="gg">Perempuan</label>

                        <input type="radio" name="jenis_kelamin" id="radioL" value="L" {{ $curG === 'L' ? 'checked' : '' }} onchange="switchTheme('b')">
                        <label for="radioL" class="bb">Laki-laki</label>
                    </div>

                    <label>Alergi atau Pantangan Makanan (Kosongkan jika tidak ada)</label>
                    <div class="ck">
                        @php
                            $listAlergi = [
                                'telur' => 'Telur',
                                'ikan' => 'Ikan',
                                'kedelai' => 'Kedelai',
                                'susu' => 'Susu sapi',
                                'kacang' => 'Kacang',
                                'udang' => 'Udang',
                            ];
                            $userAlergi = old('alergi', $child->alergi ?? []);
                        @endphp
                        @foreach($listAlergi as $k => $label)
                            <label>
                                <input type="checkbox" name="alergi[]" value="{{ $k }}" {{ in_array($k, $userAlergi) ? 'checked' : '' }}>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>

                    <div style="margin:1rem 0;">
                        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-weight:600;">
                            <input type="hidden" name="masih_asi" value="0">
                            <input type="checkbox" name="masih_asi" value="1" {{ old('masih_asi', $child->masih_asi ?? true) ? 'checked' : '' }}>
                            Apakah anak masih mendapat ASI?
                        </label>
                    </div>

                    <button type="submit" class="btn" style="width:100%">Simpan Profil</button>
                </form>

                @if($child)
                    <div style="margin-top:1.1rem;padding-top:.9rem;border-top:1px solid var(--s);text-align:center;">
                        <form action="{{ route('anak.destroy', $child->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data anak ini beserta semua riwayat pengukurannya?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger-link">Hapus Profil & Seluruh Data</button>
                        </form>
                    </div>
                @endif
            </div>

            {{-- Form Input Pengukuran --}}
            <div class="card" id="catatan-pengukuran">
                <h2>Catat Pengukuran Baru</h2>
                @if(!$child)
                    <p style="color:var(--mu);margin-top:1rem;">Simpan profil anak terlebih dahulu sebelum mencatat hasil timbang BB dan ukur TB.</p>
                @else
                    <form action="{{ route('pengukuran.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="child_id" value="{{ $child->id }}">

                        <label for="md">Tanggal Pengukuran</label>
                        <input id="md" name="tanggal" type="date" max="{{ date('Y-m-d') }}" value="{{ old('tanggal', date('Y-m-d')) }}" required>

                        <label for="bw">Berat Badan (kg)</label>
                        <input id="bw" name="bb" type="number" step="0.05" min="2" max="20" placeholder="Misal: 7.85" value="{{ old('bb') }}" required>

                        <label for="bl">Panjang / Tinggi Badan (cm)</label>
                        <input id="bl" name="tb" type="number" step="0.1" min="45" max="110" placeholder="Misal: 68.5" value="{{ old('tb') }}" required>

                        @php
                            $usiaDef = isset($usiaSekarang) ? $usiaSekarang : 0;
                            $defaultCaraUkur = old('cara_ukur', $usiaDef >= 24.0 ? 'berdiri' : 'berbaring');
                        @endphp
                        <label for="cara_ukur">Cara Pengukuran</label>
                        <select id="cara_ukur" name="cara_ukur">
                            <option value="berbaring" {{ $defaultCaraUkur === 'berbaring' ? 'selected' : '' }}>Berbaring (Panjang Badan - Balita &lt; 2 thn)</option>
                            <option value="berdiri" {{ $defaultCaraUkur === 'berdiri' ? 'selected' : '' }}>Berdiri (Tinggi Badan - Anak sudah dapat berdiri tegak)</option>
                        </select>

                        @if(session('perlu_verifikasi') || $errors->has('perlu_verifikasi') || old('konfirmasi_data'))
                            <div class="warn r" style="margin:.4rem 0 .8rem;">
                                <b>Nilai tampak tidak wajar, periksa kembali BB dan TB.</b>
                                <p style="margin:.35rem 0 .5rem;font-size:.86rem;">
                                    Hasil perhitungan Z-score berada di luar rentang wajar WHO. Jika angka pengukuran memang benar, centang konfirmasi di bawah lalu simpan ulang.
                                </p>
                                <label style="display:flex;gap:.5rem;align-items:center;font-weight:700;cursor:pointer;">
                                    <input type="checkbox" name="konfirmasi_data" value="1" {{ old('konfirmasi_data') ? 'checked' : '' }} style="width:auto;margin:0;">
                                    <span>Data sudah benar</span>
                                </label>
                            </div>
                        @endif

                        <p style="color:var(--mu);font-size:.85rem;margin:0 0 .8rem">
                            Gunakan data buku KIA atau hasil penimbangan Posyandu untuk akurasi terbaik.
                        </p>

                        <button type="submit" class="btn" style="width:100%">Simpan Pengukuran</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Tabel Riwayat Pengukuran --}}
        @if($child && $child->measurements->count() > 0)
            <div class="card" style="margin-top:1.5rem">
                <h3>Riwayat Pengukuran & Evaluasi Gizi</h3>
                <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>BB</th>
                            <th>TB/PB</th>
                            <th>Posisi</th>
                            <th>Status Gizi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($child->measurements as $ms)
                            <tr>
                                <td>
                                    {{ $ms->tanggal->format('d/m/Y') }}
                                    @if($loop->last)
                                        <span class="tag h">Terbaru</span>
                                    @endif
                                </td>
                                <td><b>{{ $ms->bb }} kg</b></td>
                                <td><b>{{ $ms->tb }} cm</b></td>
                                <td>{{ ucfirst($ms->cara_ukur) }}</td>
                                <td>
                                    @if($ms->nutritionStatus)
                                        <span class="tag {{ $ms->nutritionStatus->level === 'hijau' ? 'h' : '' }}" style="{{ $ms->nutritionStatus->level === 'merah' ? 'background:var(--r);color:#fff;' : ($ms->nutritionStatus->level === 'kuning' ? 'background:var(--y);color:#fff;' : '') }}">
                                            {{ ucfirst($ms->nutritionStatus->level) }}
                                        </span>
                                        @if($ms->nutritionStatus->perlu_verifikasi)
                                            <span class="tag" style="background:var(--y);color:#fff;">Perlu verifikasi</span>
                                        @endif
                                        <small>{{ $ms->nutritionStatus->kategori }}</small>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <form action="{{ route('pengukuran.destroy', $ms->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus pengukuran ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn o sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        @endif

        @if($child)
            @php
                $riwayatReaksi = $child->foodLogs()->with('recipe')->whereNotNull('reaksi')->where('reaksi', '!=', 'tidak_ada')->limit(20)->get();
            @endphp
            @if($riwayatReaksi->isNotEmpty())
                <div class="card" style="margin-top:2rem;">
                    <h2>Catatan Reaksi Setelah Makan</h2>
                    <p style="font-size:.88rem;color:var(--mu);margin-bottom:.75rem;">
                        Simpanan catatan ini dapat ditunjukkan kepada tenaga kesehatan saat konsultasi.
                    </p>
                    <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Makanan</th>
                                <th>Reaksi</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($riwayatReaksi as $rr)
                                <tr>
                                    <td>{{ $rr->tanggal->format('d/m/Y') }}</td>
                                    <td>{{ $rr->recipe?->nama ?? $rr->deskripsi_bebas ?? '-' }}</td>
                                    <td><span class="tag">{{ ucfirst($rr->reaksi) }}</span></td>
                                    <td>{{ $rr->catatan ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
            @endif
        @endif
    </div>
</section>
@endsection

@section('scripts')
<script>
    function switchTheme(t) {
        document.documentElement.dataset.t = t;
    }
    @if(session('perlu_verifikasi') || $errors->has('perlu_verifikasi'))
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('catatan-pengukuran')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    @endif
</script>
@endsection

