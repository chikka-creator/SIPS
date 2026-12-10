@include('letters.templates.partials.kop')

<div style="text-align:center; margin:22px 0 18px;">
    <div style="font-weight:bold; font-size:17px; text-transform:uppercase; text-decoration:underline;">Surat Permohonan Dana / Peminjaman Fasilitas</div>
    <div style="font-size:12px; margin-top:4px;">Nomor: {{ $letter->letter_number ?? '(nomor surat diterbitkan saat ACC)' }}</div>
</div>

<p style="font-size:13px; line-height:1.6; text-align:justify;">
    Sehubungan dengan kebutuhan kegiatan <strong>{{ $letter->title }}</strong> oleh
    {{ $letter->organization?->name }}, bersama ini kami mengajukan permohonan dana /
    peminjaman fasilitas sebagaimana diuraikan berikut.
</p>

@include('letters.templates.partials.isi')

<p style="font-size:13px; line-height:1.6; text-align:justify; margin-top:14px;">
    Demikian permohonan ini dibuat. Atas perhatian dan bantuannya, kami ucapkan terima kasih.
</p>

@include('letters.templates.partials.tanda-tangan')
