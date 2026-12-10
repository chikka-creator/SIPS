<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center h-9 px-4 rounded bg-surface border border-[#8E3029] text-sm font-medium text-[#8E3029] hover:bg-[#F5DFDC] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#8E3029] focus-visible:ring-offset-2 disabled:opacity-50 transition-colors duration-150']) }}>
    {{ $slot }}
</button>
