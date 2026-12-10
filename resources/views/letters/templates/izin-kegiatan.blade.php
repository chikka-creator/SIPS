@include('letters.templates.partials.kop')

<div style="text-align:center; margin:22px 0 18px;">
    <div style="font-weight:bold; font-size:17px; text-transform:uppercase; text-decoration:underline;">Surat Izin Kegiatan</div>
    <div style="font-size:12px; margin-top:4px;">Nomor: {{ $letter->letter_number ?? '(nomor surat diterbitkan saat ACC)' }}</div>
</div>

<p style="font-size:13px; line-height:1.6; text-align:justify;">
    Sehubungan dengan kegiatan <strong>{{ $letter->title }}</strong> yang akan dilaksanakan oleh
    {{ $letter->organization?->name }}, bersama ini kami mengajukan permohonan izin kegiatan
    sebagaimana diuraikan berikut.
</p>

@include('letters.templates.partials.isi')

<p style="font-size:13px; line-height:1.6; text-align:justify; margin-top:14px;">
    Demikian surat izin kegiatan ini dibuat. Atas perhatian dan izin yang diberikan, kami ucapkan terima kasih.
</p>

@include('letters.templates.partials.tanda-tangan')
