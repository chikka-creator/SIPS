@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex items-center h-10 px-3 rounded text-sm font-medium text-brand bg-brand-tint focus:outline-none focus-visible:ring-2 focus-visible:ring-brand'
            : 'flex items-center h-10 px-3 rounded text-sm font-medium text-muted hover:text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
