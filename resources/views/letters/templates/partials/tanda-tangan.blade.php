@php
    $requiresPrincipal = (bool) ($letter->letterType?->requires_principal ?? false);
    $isApproved = $letter->status?->value === 'disetujui' || $letter->status?->value === 'dicetak';
    $city = $settings['school_name'] ?? 'sekolah';
    $signDate = $letter->approved_at ?? now();
@endphp

<div style="margin-top:36px; font-size:13px; display:flex; gap:24px; justify-content:flex-end;">
    <div style="text-align:left; min-width:220px;">
        <div>Waka Kesiswaan,</div>
        <div style="height:74px; margin-top:6px;">
            @if($isApproved && !empty($settings['waka_signature_path']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($settings['waka_signature_path']))
                <img src="{{ asset('storage/'.$settings['waka_signature_path']) }}" alt="Tanda tangan Waka Kesiswaan" style="max-height:74px; width:auto;">
            @endif
        </div>
        <div><strong><u>{{ $settings['waka_name'] ?? '(Nama Waka Kesiswaan)' }}</u></strong></div>
        @if(!empty($settings['waka_nip']))
            <div>NIP. {{ $settings['waka_nip'] }}</div>
        @endif
    </div>

    @if($requiresPrincipal)
        <div style="text-align:left; min-width:220px;">
            <div>Kepala Sekolah,</div>
            <div style="height:74px; margin-top:6px;">
                @if($isApproved && !empty($settings['kepsek_signature_path']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($settings['kepsek_signature_path']))
                    <img src="{{ asset('storage/'.$settings['kepsek_signature_path']) }}" alt="Tanda tangan Kepala Sekolah" style="max-height:74px; width:auto;">
                @endif
            </div>
            <div><strong><u>{{ $settings['kepsek_name'] ?? '(Nama Kepala Sekolah)' }}</u></strong></div>
            @if(!empty($settings['kepsek_nip']))
                <div>NIP. {{ $settings['kepsek_nip'] }}</div>
            @endif
        </div>
    @endif
</div>
