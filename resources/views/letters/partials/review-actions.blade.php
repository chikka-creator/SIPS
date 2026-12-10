@if(!empty($approveRoute))
    <form method="POST" action="{{ $approveRoute }}" class="space-y-3 border-t border-gray-100 pt-4">
        @csrf
        <div>
            <x-input-label for="approve_note" value="Catatan ACC (opsional)" />
            <textarea id="approve_note" name="note" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
        </div>
        <x-primary-button>{{ $approveLabel ?? 'ACC / Setujui' }}</x-primary-button>
    </form>
@endif

<form method="POST" action="{{ route('letters.revise', $letter) }}" class="space-y-3 border-t border-gray-100 pt-4">
    @csrf
    <div>
        <x-input-label for="revise_note" value="Catatan Revisi (wajib diisi)" />
        <textarea id="revise_note" name="note" rows="3" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('note') }}</textarea>
        <x-input-error :messages="$errors->get('note')" class="mt-2" />
    </div>
    <button type="submit" class="rounded-md bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700">Minta Revisi</button>
</form>

<form method="POST" action="{{ route('letters.reject', $letter) }}" class="space-y-3 border-t border-gray-100 pt-4" onsubmit="return confirm('Tolak surat ini?');">
    @csrf
    <div>
        <x-input-label for="reject_note" value="Alasan Penolakan (wajib diisi)" />
        <textarea id="reject_note" name="note" rows="3" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('note') }}</textarea>
        <x-input-error :messages="$errors->get('note')" class="mt-2" />
    </div>
    <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">Tolak Surat</button>
</form>
