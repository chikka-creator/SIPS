@if(!empty($approveRoute))
    <form method="POST" action="{{ $approveRoute }}" class="space-y-3 border-t border-line pt-4">
        @csrf
        <div>
            <x-input-label for="approve_note" value="Catatan persetujuan (opsional)" />
            <textarea id="approve_note" name="note" rows="2" class="mt-1 block w-full rounded border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"></textarea>
        </div>
        <x-primary-button>{{ $approveLabel ?? 'Setujui' }}</x-primary-button>
    </form>
@endif

<form method="POST" action="{{ route('letters.revise', $letter) }}" class="space-y-3 border-t border-line pt-4">
    @csrf
    <div>
        <x-input-label for="revise_note" value="Catatan revisi (wajib diisi)" />
        <textarea id="revise_note" name="note" rows="3" required class="mt-1 block w-full rounded border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">{{ old('note') }}</textarea>
        <p class="mt-1 text-xs text-muted">Tuliskan bagian yang perlu diperbaiki agar pengaju dapat menindaklanjuti.</p>
        <x-input-error :messages="$errors->get('note')" class="mt-2" />
    </div>
    <button type="submit" class="inline-flex h-9 items-center rounded border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Minta revisi</button>
</form>

<form method="POST" action="{{ route('letters.reject', $letter) }}" class="space-y-3 border-t border-line pt-4" onsubmit="return confirm('Tolak surat ini?');">
    @csrf
    <div>
        <x-input-label for="reject_note" value="Alasan penolakan (wajib diisi)" />
        <textarea id="reject_note" name="note" rows="3" required class="mt-1 block w-full rounded border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">{{ old('note') }}</textarea>
        <x-input-error :messages="$errors->get('note')" class="mt-2" />
    </div>
    <button type="submit" class="inline-flex h-9 items-center rounded border border-[#8E3029] bg-surface px-4 text-sm font-medium text-[#8E3029] hover:bg-[#F5DFDC] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#8E3029] focus-visible:ring-offset-2">Tolak surat</button>
</form>
