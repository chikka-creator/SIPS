<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Pratinjau Surat</h2>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $letter->status->badgeClass() }}">{{ $letter->status->label() }}</span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-4">
            <div class="flex justify-end">
                <a href="{{ route('letters.show', $letter) }}" class="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm ring-1 ring-gray-300 hover:bg-gray-50">Kembali ke Detail</a>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-8">
                @include($templateView, ['letter' => $letter, 'settings' => $settings])
            </div>
            <p class="text-xs text-gray-500">Pratinjau dari template surat. PDF resmi (dengan nomor surat) dapat diunduh dari halaman detail setelah surat disetujui.</p>
        </div>
    </div>
</x-app-layout>
