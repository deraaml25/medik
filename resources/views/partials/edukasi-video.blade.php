@php
    $kemenkesVideos = [
        [
            'id' => 'X8co_nGAIlY',
            'judul' => 'Makanan Pendamping ASI (MPASI)',
            'sumber' => 'Ayo Sehat Kementerian Kesehatan RI',
            'ringkas' => 'Panduan dasar pemenuhan gizi anak usia 6 bulan ke atas melalui MPASI bergizi seimbang.',
        ],
        [
            'id' => 'NU_MDQ2iNYE',
            'judul' => 'Cegah Stunting dengan ABCDE',
            'sumber' => 'Ayo Sehat Kementerian Kesehatan RI',
            'ringkas' => 'Langkah praktis pencegahan stunting dan pemantauan pertumbuhan anak sejak dini.',
        ],
        [
            'id' => 'qwc5_I0_gnY',
            'judul' => 'MP-ASI Usia 12–23 Bulan',
            'sumber' => 'Direktorat Kesehatan Keluarga, Kemenkes RI',
            'ringkas' => 'Penyesuaian tekstur, porsi, dan variasi pangan lokal untuk pertumbuhan optimal.',
        ],
    ];
    $firstVideo = $kemenkesVideos[0];
@endphp

<div class="edu-section" id="videoEdukasiKemenkes">
    <div class="edu-head">
        <div>
            <span class="tag h">Sumber Resmi: Kementerian Kesehatan RI</span>
            <h2 style="margin-top:.35rem;">Video Edukasi MPASI &amp; Pertumbuhan Anak</h2>
            <p class="edu-sub">
                Pelajari panduan resmi pemenuhan gizi dan pencegahan stunting dari kanal edukasi Kementerian Kesehatan RI.
            </p>
        </div>
    </div>

    <div class="card edu-card" style="margin-top:1rem;">
        <div class="edu-player-wrap">
            <iframe
                id="eduVideoFrame"
                src="https://www.youtube-nocookie.com/embed/{{ $firstVideo['id'] }}?rel=0"
                title="{{ $firstVideo['judul'] }} - {{ $firstVideo['sumber'] }}"
                loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen>
            </iframe>
        </div>

        <div class="edu-active-meta">
            <div>
                <strong id="eduActiveTitle">{{ $firstVideo['judul'] }}</strong>
                <div id="eduActiveSource" style="font-size:.84rem;color:var(--mu);">
                    {{ $firstVideo['sumber'] }} &middot; {{ $firstVideo['ringkas'] }}
                </div>
            </div>
            <a id="eduWatchLink" href="https://www.youtube.com/watch?v={{ $firstVideo['id'] }}" target="_blank" rel="noopener noreferrer" class="btn o sm">
                Buka di YouTube &nearr;
            </a>
        </div>

        <div class="edu-tabs" role="tablist" aria-label="Pilih Video Edukasi Kemenkes RI">
            @foreach($kemenkesVideos as $idx => $v)
                <button
                    type="button"
                    class="edu-tab {{ $idx === 0 ? 'active' : '' }}"
                    data-video-id="{{ $v['id'] }}"
                    data-video-title="{{ $v['judul'] }}"
                    data-video-source="{{ $v['sumber'] }}"
                    data-video-desc="{{ $v['ringkas'] }}"
                    role="tab"
                    aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                    onclick="selectEduVideo(this)">
                    <span class="edu-tab-num">0{{ $idx + 1 }}</span>
                    <span>
                        <strong style="display:block;font-size:.92rem;">{{ $v['judul'] }}</strong>
                        <small style="color:var(--mu);font-size:.78rem;">{{ $v['sumber'] }}</small>
                    </span>
                </button>
            @endforeach
        </div>
    </div>
</div>

<script>
    function selectEduVideo(btn) {
        const vid = btn.dataset.videoId;
        const title = btn.dataset.videoTitle || '';
        const source = btn.dataset.videoSource || '';
        const desc = btn.dataset.videoDesc || '';

        const frame = document.getElementById('eduVideoFrame');
        const activeTitle = document.getElementById('eduActiveTitle');
        const activeSource = document.getElementById('eduActiveSource');
        const watchLink = document.getElementById('eduWatchLink');

        if (frame && vid) {
            frame.src = `https://www.youtube-nocookie.com/embed/${vid}?rel=0`;
            frame.title = `${title} - ${source}`;
        }
        if (activeTitle) activeTitle.textContent = title;
        if (activeSource) activeSource.textContent = `${source} · ${desc}`;
        if (watchLink && vid) watchLink.href = `https://www.youtube.com/watch?v=${vid}`;

        document.querySelectorAll('.edu-tab').forEach((el) => {
            const isActive = el === btn;
            el.classList.toggle('active', isActive);
            el.setAttribute('aria-selected', String(isActive));
        });
    }
</script>
