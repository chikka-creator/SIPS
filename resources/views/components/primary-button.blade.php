<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center h-9 px-4 rounded bg-brand text-sm font-medium text-white hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 disabled:opacity-50 transition-colors duration-150']) }}>
    {{ $slot }}
</button>
