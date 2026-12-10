@php
    $content = $letter->content ?? [];
@endphp

<div class="space-y-8">
    {{-- Mode --}}
    <div>
        <span class="text-sm font-medium text-ink">Mode surat</span>
        <div class="mt-2 grid grid-cols-2 overflow-hidden rounded border border-line" role="tablist" aria-label="Mode surat">
            <label class="cursor-pointer">
                <input type="radio" name="mode" value="form" x-model="mode" class="peer sr-only">
                <span class="flex h-10 items-center justify-center text-sm font-medium text-muted peer-focus-visible:ring-2 peer-focus-visible:ring-brand peer-checked:bg-brand-tint peer-checked:text-brand">Isi formulir</span>
            </label>
            <label class="cursor-pointer border-l border-line">
                <input type="radio" name="mode" value="upload" x-model="mode" class="peer sr-only">
                <span class="flex h-10 items-center justify-center text-sm font-medium text-muted peer-focus-visible:ring-2 peer-focus-visible:ring-brand peer-checked:bg-brand-tint peer-checked:text-brand">Unggah file</span>
            </label>
        </div>
        <x-input-error :messages="$errors->get('mode')" class="mt-2" />
    </div>

    {{-- Informasi surat --}}
    <section>
        <h3 class="text-base font-semibold text-ink">Informasi surat</h3>
        <div class="mt-4 space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="organization_id" value="Organisasi" />
                    <select id="organization_id" name="organization_id" required x-model="organization_id"
                        @change="organizationLabel = $event.target.selectedOptions[0]?.text ?? ''"
                        class="mt-1 block h-10 w-full rounded border border-line bg-surface px-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
                        <option value="">Pilih organisasi</option>
                        @foreach($organizations as $organization)
                            <option value="{{ $organization->id }}" @selected(old('organization_id', $letter->organization_id) == $organization->id)>{{ $organization->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('organization_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="letter_type_id" value="Jenis surat" />
                    <select id="letter_type_id" name="letter_type_id" required x-model="letter_type_id"
                        @change="letterTypeLabel = $event.target.selectedOptions[0]?.text ?? ''"
                        class="mt-1 block h-10 w-full rounded border border-line bg-surface px-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
                        <option value="">Pilih jenis surat</option>
                        @foreach($letterTypes as $type)
                            <option value="{{ $type->id }}" @selected(old('letter_type_id', $letter->letter_type_id) == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('letter_type_id')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="title" value="Judul atau nama kegiatan" />
                <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" x-model="title" :value="old('title', $letter->title)" required />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>
        </div>
    </section>

    {{-- Waktu dan tempat --}}
    <section class="border-t border-line pt-6">
        <h3 class="text-base font-semibold text-ink">Waktu dan tempat</h3>
        <div class="mt-4 grid gap-5 sm:grid-cols-3">
            <div>
                <x-input-label for="activity_date_start" value="Tanggal mulai" />
                <x-text-input id="activity_date_start" name="activity_date_start" type="date" class="mt-1 block w-full" x-model="activity_date_start" :value="old('activity_date_start', $letter->activity_date_start?->format('Y-m-d'))" />
                <x-input-error :messages="$errors->get('activity_date_start')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="activity_date_end" value="Tanggal selesai" />
                <x-text-input id="activity_date_end" name="activity_date_end" type="date" class="mt-1 block w-full" x-model="activity_date_end" :value="old('activity_date_end', $letter->activity_date_end?->format('Y-m-d'))" />
                <x-input-error :messages="$errors->get('activity_date_end')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="location" value="Tempat" />
                <x-text-input id="location" name="location" type="text" class="mt-1 block w-full" x-model="location" :value="old('location', $letter->location)" />
                <x-input-error :messages="$errors->get('location')" class="mt-2" />
            </div>
        </div>
    </section>

    {{-- Isi surat --}}
    <section class="border-t border-line pt-6">
        <h3 class="text-base font-semibold text-ink">Isi surat</h3>
        <p class="mt-1 text-xs text-muted" x-show="mode === 'upload'">Untuk mode unggah file, bagian ini adalah ringkasan surat yang diunggah.</p>
        <div class="mt-4 space-y-5">
            <div>
                <x-input-label for="content_description" value="Deskripsi atau tujuan kegiatan" />
                <textarea id="content_description" name="content[description]" rows="5" required x-model="description" class="mt-1 block w-full rounded border border-line bg-surface px-3 py-2 text-sm text-ink shadow-none focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">{{ old('content.description', $content['description'] ?? '') }}</textarea>
                <x-input-error :messages="$errors->get('content.description')" class="mt-2" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="content_participants" value="Peserta atau jumlah peserta (opsional)" />
                    <x-text-input id="content_participants" name="content[participants]" type="text" class="mt-1 block w-full" x-model="participants" :value="old('content.participants', $content['participants'] ?? '')" />
                    <x-input-error :messages="$errors->get('content.participants')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="content_amount" value="Jumlah anggaran (Rp, opsional)" />
                    <x-text-input id="content_amount" name="content[amount]" type="number" min="0" step="any" class="mt-1 block w-full" x-model="amount" :value="old('content.amount', $content['amount'] ?? '')" />
                    <x-input-error :messages="$errors->get('content.amount')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="content_students" value="Daftar siswa untuk dispensasi (opsional, satu per baris)" />
                <textarea id="content_students" name="content[students]" rows="3" x-model="students" class="mt-1 block w-full rounded border border-line bg-surface px-3 py-2 text-sm text-ink shadow-none focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">{{ old('content.students', $content['students'] ?? '') }}</textarea>
                <x-input-error :messages="$errors->get('content.students')" class="mt-2" />
            </div>
        </div>
    </section>

    {{-- Penanggung jawab --}}
    <section class="border-t border-line pt-6">
        <h3 class="text-base font-semibold text-ink">Penanggung jawab</h3>
        <div class="mt-4">
            <x-input-label for="content_person_in_charge" value="Nama penanggung jawab" />
            <x-text-input id="content_person_in_charge" name="content[person_in_charge]" type="text" class="mt-1 block w-full" x-model="person_in_charge" :value="old('content.person_in_charge', $content['person_in_charge'] ?? '')" />
            <p class="mt-1 text-xs text-muted">Wajib untuk mode isi formulir. Pada mode unggah file boleh dikosongkan.</p>
            <x-input-error :messages="$errors->get('content.person_in_charge')" class="mt-2" />
        </div>
    </section>

    {{-- File surat (mode upload) --}}
    <section class="border-t border-line pt-6" x-show="mode === 'upload'" x-transition.opacity.duration.150ms>
        <h3 class="text-base font-semibold text-ink">File surat</h3>
        <div class="mt-4">
            <x-input-label for="file" value="Unggah file surat" />
            @if($letter->file_path)
                <p class="mt-1 text-xs text-muted">File saat ini: <span class="font-medium text-ink">{{ basename($letter->file_path) }}</span>. Unggah baru untuk mengganti.</p>
            @endif
            <input id="file" name="file" type="file" accept=".pdf,.doc,.docx" class="mt-1 block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line file:bg-surface file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-canvas">
            <p class="mt-1 text-xs text-muted">PDF, DOC, atau DOCX, maksimal 5 MB.</p>
            <x-input-error :messages="$errors->get('file')" class="mt-2" />
        </div>
    </section>

    {{-- Lampiran --}}
    <section class="border-t border-line pt-6">
        <h3 class="text-base font-semibold text-ink">Lampiran</h3>
        <div class="mt-4">
            <x-input-label for="attachments" value="Lampiran tambahan (opsional)" />
            <input id="attachments" name="attachments[]" type="file" multiple accept=".pdf,.doc,.docx" class="mt-1 block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line file:bg-surface file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-canvas">
            <p class="mt-1 text-xs text-muted">Boleh lebih dari satu file, masing-masing PDF/DOC/DOCX maksimal 5 MB.</p>
            <x-input-error :messages="$errors->get('attachments')" class="mt-2" />
            <x-input-error :messages="$errors->get('attachments.*')" class="mt-2" />
        </div>
    </section>
</div>
