@php
    $content = $letter->content ?? [];
    $start = $letter->activity_date_start;
    $end = $letter->activity_date_end;
@endphp

<table style="width:100%; font-size:13px; margin-bottom:16px;">
    <tr>
        <td style="width:180px; padding:2px 0;">Organisasi</td>
        <td>: {{ $letter->organization?->name }}</td>
    </tr>
    <tr>
        <td style="padding:2px 0;">Judul / Nama Kegiatan</td>
        <td>: {{ $letter->title }}</td>
    </tr>
    @if($start)
        <tr>
            <td style="padding:2px 0;">Tanggal Kegiatan</td>
            <td>: {{ $start->translatedFormat('d F Y') }}@if($end && $end->ne($start)) s.d. {{ $end->translatedFormat('d F Y') }}@endif</td>
        </tr>
    @endif
    @if($letter->location)
        <tr>
            <td style="padding:2px 0;">Tempat</td>
            <td>: {{ $letter->location }}</td>
        </tr>
    @endif
    @if(!empty($content['person_in_charge']))
        <tr>
            <td style="padding:2px 0;">Penanggung Jawab</td>
            <td>: {{ $content['person_in_charge'] }}</td>
        </tr>
    @endif
</table>

@if(!empty($content['description']))
    <div style="font-size:13px; line-height:1.6; text-align:justify;">
        {!! nl2br(e($content['description'])) !!}
    </div>
@endif

@if(!empty($content['participants']))
    <p style="font-size:13px; margin-top:12px;"><strong>Peserta:</strong> {{ $content['participants'] }}</p>
@endif

@if(!empty($content['amount']))
    <p style="font-size:13px; margin-top:12px;"><strong>Jumlah Anggaran:</strong> Rp{{ number_format((float) $content['amount'], 0, ',', '.') }}</p>
@endif

@if(!empty($content['students']))
    <p style="font-size:13px; margin-top:12px;"><strong>Daftar Siswa:</strong></p>
    <div style="font-size:13px; line-height:1.6;">{!! nl2br(e($content['students'])) !!}</div>
@endif
