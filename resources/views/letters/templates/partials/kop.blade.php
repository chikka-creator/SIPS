@php
    $kopPath = $settings['kop_surat_path'] ?? null;
    $kopExists = $kopPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($kopPath);
@endphp

@if($kopExists)
    <img src="{{ asset('storage/'.$kopPath) }}" alt="Kop surat {{ $settings['school_name'] ?? 'sekolah' }}" style="width:100%; height:auto;">
@else
    <div style="text-align:center; border-bottom:3px double #1e3a8a; padding-bottom:10px;">
        <div style="font-weight:bold; font-size:20px; text-transform:uppercase;">{{ $settings['school_name'] ?? 'SMKN 1 Surabaya' }}</div>
        <div style="font-size:12px;">{{ $settings['school_address'] ?? '' }}</div>
    </div>
@endif
