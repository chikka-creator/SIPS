@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'h-10 px-3 text-sm text-ink placeholder:text-muted bg-surface border border-line rounded focus:border-brand focus:ring-2 focus:ring-brand focus:ring-offset-2 focus:ring-offset-surface focus:outline-none']) }}>
