@extends('layouts.app')

@section('title', $materi->judul.' - SUAP SEHAT')

@section('content')
<section class="hero" style="padding-bottom:2rem">
    <div class="wrap" style="grid-template-columns:1fr">
        <h1>{{ $materi->judul }}</h1>
        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:.65rem;margin-top:1rem;">
            <a href="{{ route('materi.index') }}" class="btn o sm">Kembali ke Materi</a>
            @if($child)
                <form action="{{ route('materi.simpan', $materi->id) }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn sm">Simpan Materi</button>
                </form>
            @endif
        </div>
    </div>
</section>

<section class="bn b1">
    <svg class="wv" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 50C200 100 420 0 720 40S1200 90 1440 30V90H0Z"/>
    </svg>
    <div class="wrap">
        <article class="card">
            <div>{!! $materi->renderMarkdown() !!}</div>

            <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid #e2e8f0;font-size:.86rem;color:var(--mu);">
                <div><strong>Sumber:</strong> {{ $materi->sumber_nama }}@if($materi->referensi_id) ({{ $materi->referensi_id }})@endif</div>
                @if($materi->divalidasi_pada)
                    <div><strong>Divalidasi pada:</strong> {{ $materi->divalidasi_pada->format('d/m/Y') }}</div>
                @endif
            </div>
        </article>

        <p class="foot" style="padding:1rem 0;">
            Informasi umum, bukan pengganti konsultasi dengan tenaga kesehatan.
        </p>
    </div>
</section>
@endsection
