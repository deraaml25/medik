@extends('layouts.app')

@section('title', 'Admin - Validasi Resep MPASI')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>Validasi Resep oleh Ahli Gizi</h1>
        <p>Hanya resep yang dicentang tervalidasi yang akan direkomendasikan pada susunan menu makan orang tua.</p>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <form action="{{ route('admin.validasi.update') }}" method="POST">
            @csrf
            <div class="card">
                <h2>Daftar Template Resep MPASI</h2>
                <table style="margin-top:1rem">
                    <thead>
                        <tr>
                            <th style="width:50px;">Valid</th>
                            <th>Nama Resep</th>
                            <th>Komposisi Bahan</th>
                            <th>Langkah Singkat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recipes as $r)
                            <tr>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="validasi[]" value="{{ $r->id }}" {{ $r->status_validasi ? 'checked' : '' }} style="width:20px;height:20px;margin:0;">
                                </td>
                                <td><b>{{ $r->nama }}</b></td>
                                <td>
                                    @foreach($r->ingredients as $ing)
                                        <span class="tag">{{ $ing->food ? $ing->food->nama : '' }} ({{ $ing->gram_dasar_6_8_bulan }}g)</span>
                                    @endforeach
                                </td>
                                <td style="font-size:.85rem;color:var(--tx)">{{ $r->langkah }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div style="margin-top:1.5rem">
                    <button type="submit" class="btn">Simpan Status Validasi</button>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

