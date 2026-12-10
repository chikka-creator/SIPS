<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center h-9 px-4 rounded bg-surface border border-line text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 disabled:opacity-50 transition-colors duration-150']) }}>
    {{ $slot }}
</button>
