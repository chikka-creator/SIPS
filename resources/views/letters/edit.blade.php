<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-ink">Ubah surat</h2>
    </x-slot>

    <div class="mx-auto w-full max-w-shell px-4 py-6 sm:px-6">
        <div x-data="{
                mode: @js(old('mode', $letter->mode?->value ?? 'form')),
                organization_id: @js(old('organization_id', $letter->organization_id)),
                letter_type_id: @js(old('letter_type_id', $letter->letter_type_id)),
                organizationLabel: @js(old('organization_label', $letter->organization?->name ?? '')),
                letterTypeLabel: @js(old('letter_type_label', $letter->letterType?->name ?? '')),
                title: @js(old('title', $letter->title ?? '')),
                activity_date_start: @js(old('activity_date_start', $letter->activity_date_start?->format('Y-m-d') ?? '')),
                activity_date_end: @js(old('activity_date_end', $letter->activity_date_end?->format('Y-m-d') ?? '')),
                location: @js(old('location', $letter->location ?? '')),
                description: @js(old('content.description', $letter->content['description'] ?? '')),
                participants: @js(old('content.participants', $letter->content['participants'] ?? '')),
                amount: @js(old('content.amount', $letter->content['amount'] ?? '')),
                students: @js(old('content.students', $letter->content['students'] ?? '')),
                person_in_charge: @js(old('content.person_in_charge', $letter->content['person_in_charge'] ?? '')),
             }" class="grid items-start gap-6 lg:grid-cols-[minmax(0,720px)_minmax(0,1fr)]">
            <form method="POST" action="{{ route('letters.update', $letter) }}" enctype="multipart/form-data" class="min-w-0">
                @csrf
                @method('PUT')
                <div class="rounded border border-line bg-surface p-5 sm:p-6">
                    @include('letters._form')
                </div>

                <div class="sticky bottom-3 mt-4 flex items-center justify-between gap-3 rounded border border-line bg-surface px-4 py-3">
                    <a href="{{ route('letters.show', $letter) }}" class="text-sm font-medium text-muted hover:text-ink">Batal</a>
                    <div class="flex gap-2">
                        <x-secondary-button type="submit" name="intent" value="draft">Simpan perubahan</x-secondary-button>
                        <x-primary-button name="intent" value="submit">{{ $letter->status->value === 'revisi' ? 'Ajukan ulang' : 'Ajukan surat' }}</x-primary-button>
                    </div>
                </div>
            </form>

            @include('letters._live-preview')
        </div>
    </div>
</x-app-layout>
