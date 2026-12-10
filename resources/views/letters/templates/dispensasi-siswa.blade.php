@include('letters.templates.partials.kop')

<div style="text-align:center; margin:22px 0 18px;">
    <div style="font-weight:bold; font-size:17px; text-transform:uppercase; text-decoration:underline;">Surat Dispensasi Siswa</div>
    <div style="font-size:12px; margin-top:4px;">Nomor: {{ $letter->letter_number ?? '(nomor surat diterbitkan saat ACC)' }}</div>
</div>

<p style="font-size:13px; line-height:1.6; text-align:justify;">
    Bersama ini kami memohon dispensasi bagi siswa yang namanya tercantum di bawah ini
    sehubungan dengan kegiatan <strong>{{ $letter->title }}</strong> oleh
    {{ $letter->organization?->name }}.
</p>

@include('letters.templates.partials.isi')

<p style="font-size:13px; line-height:1.6; text-align:justify; margin-top:14px;">
    Demikian surat dispensasi ini dibuat untuk dapat dipergunakan sebagaimana mestinya.
</p>

@include('letters.templates.partials.tanda-tangan')
