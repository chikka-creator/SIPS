<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-semibold text-xl text-ink leading-tight">Pratinjau Surat</h2>
            <x-status-badge :status="$letter->status" />
        </div>
    </x-slot>

    <div class="mx-auto w-full max-w-shell px-4 py-6 sm:px-6">
        <div class="mx-auto max-w-3xl space-y-4">
            <div class="no-print flex justify-end">
                <a href="{{ route('letters.show', $letter) }}" class="inline-flex h-9 items-center rounded border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Kembali ke detail</a>
            </div>
            <div class="border border-line bg-surface p-8 font-letter text-base leading-[1.5] text-ink sm:p-10">
                @include($templateView, ['letter' => $letter, 'settings' => $settings])
            </div>
            <p class="no-print text-xs text-muted">Pratinjau mengikuti template surat. PDF resmi dengan nomor surat dapat diunduh dari halaman detail setelah surat disetujui.</p>
        </div>
    </div>
</x-app-layout>
