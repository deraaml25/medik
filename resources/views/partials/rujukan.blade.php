<div class="warn r" role="alert" style="margin:.8rem 0;">
    <b>Peringatan Rujukan:</b>
    Status gizi anak memerlukan pemeriksaan tenaga kesehatan. Segera ke puskesmas atau Posyandu; tanyakan layanan gizi/PMT.
    @if(!empty($tampilkanAlasan) && !empty($alasanMerah))
        <ul style="margin:.5rem 0 0;padding-left:1.25rem;">
            @foreach($alasanMerah as $alasan)
                <li>{{ $alasan }}</li>
            @endforeach
        </ul>
    @endif
</div>
