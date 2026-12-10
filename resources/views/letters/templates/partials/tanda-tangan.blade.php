@php
    $requiresPrincipal = (bool) ($letter->letterType?->requires_principal ?? false);
    $isApproved = in_array($letter->status?->value, ['disetujui', 'dicetak'], true);

    $signatureSrc = function (?string $path) use ($isApproved): ?string {
        if (! $isApproved || empty($path)) {
            return null;
        }

        if (str_starts_with($path, 'data:')) {
            return $path;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->exists($path)
            ? asset('storage/'.$path)
            : null;
    };

    $wakaSignature = $signatureSrc($settings['waka_signature_path'] ?? null);
    $kepsekSignature = $signatureSrc($settings['kepsek_signature_path'] ?? null);
@endphp

<table style="width:100%; margin-top:36px; font-size:13px;">
    <tr>
        @if($requiresPrincipal)
            <td style="width:50%; vertical-align:top; padding-right:16px;">
                <div>Waka Kesiswaan,</div>
                <div style="height:74px; margin-top:6px;">
                    @if($wakaSignature)
                        <img src="{{ $wakaSignature }}" alt="Tanda tangan Waka Kesiswaan" style="max-height:74px; width:auto;">
                    @endif
                </div>
                <div><strong><u>{{ $settings['waka_name'] ?? '(Nama Waka Kesiswaan)' }}</u></strong></div>
                @if(!empty($settings['waka_nip']))
                    <div>NIP. {{ $settings['waka_nip'] }}</div>
                @endif
            </td>
            <td style="width:50%; vertical-align:top; padding-left:16px;">
                <div>Kepala Sekolah,</div>
                <div style="height:74px; margin-top:6px;">
                    @if($kepsekSignature)
                        <img src="{{ $kepsekSignature }}" alt="Tanda tangan Kepala Sekolah" style="max-height:74px; width:auto;">
                    @endif
                </div>
                <div><strong><u>{{ $settings['kepsek_name'] ?? '(Nama Kepala Sekolah)' }}</u></strong></div>
                @if(!empty($settings['kepsek_nip']))
                    <div>NIP. {{ $settings['kepsek_nip'] }}</div>
                @endif
            </td>
        @else
            <td style="width:50%;"></td>
            <td style="width:50%; vertical-align:top; padding-left:16px;">
                <div>Waka Kesiswaan,</div>
                <div style="height:74px; margin-top:6px;">
                    @if($wakaSignature)
                        <img src="{{ $wakaSignature }}" alt="Tanda tangan Waka Kesiswaan" style="max-height:74px; width:auto;">
                    @endif
                </div>
                <div><strong><u>{{ $settings['waka_name'] ?? '(Nama Waka Kesiswaan)' }}</u></strong></div>
                @if(!empty($settings['waka_nip']))
                    <div>NIP. {{ $settings['waka_nip'] }}</div>
                @endif
            </td>
        @endif
    </tr>
</table>
