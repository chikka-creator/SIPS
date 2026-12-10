@include('letters.templates.partials.kop')

<div style="text-align:center; margin:22px 0 18px;">
    <div style="font-weight:bold; font-size:17px; text-transform:uppercase; text-decoration:underline;">{{ $letter->letterType?->name ?? 'Surat' }}</div>
    <div style="font-size:12px; margin-top:4px;">Nomor: {{ $letter->letter_number ?? '(nomor surat diterbitkan saat ACC)' }}</div>
</div>

@include('letters.templates.partials.isi')

@include('letters.templates.partials.tanda-tangan')
