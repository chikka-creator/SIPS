@props(['status'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center h-6 px-2 rounded-sm text-xs font-medium whitespace-nowrap '.$status->badgeClass()]) }}>
    {{ $status->label() }}
</span>
