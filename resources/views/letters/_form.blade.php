@php
    $content = $letter->content ?? [];
@endphp

<div class="space-y-5">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="organization_id" value="Organisasi" />
            <select id="organization_id" name="organization_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">-- Pilih organisasi --</option>
                @foreach($organizations as $organization)
                    <option value="{{ $organization->id }}" @selected(old('organization_id', $letter->organization_id) == $organization->id)>{{ $organization->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('organization_id')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="letter_type_id" value="Jenis Surat" />
            <select id="letter_type_id" name="letter_type_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">-- Pilih jenis surat --</option>
                @foreach($letterTypes as $type)
                    <option value="{{ $type->id }}" @selected(old('letter_type_id', $letter->letter_type_id) == $type->id)>
                        {{ $type->name }}@if($type->requires_principal) (lanjut ACC Kepala Sekolah)@endif
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('letter_type_id')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="title" value="Judul / Nama Kegiatan" />
        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $letter->title)" required />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <x-input-label for="activity_date_start" value="Tanggal Mulai Kegiatan" />
            <x-text-input id="activity_date_start" name="activity_date_start" type="date" class="mt-1 block w-full" :value="old('activity_date_start', $letter->activity_date_start?->format('Y-m-d'))" />
            <x-input-error :messages="$errors->get('activity_date_start')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="activity_date_end" value="Tanggal Selesai Kegiatan" />
            <x-text-input id="activity_date_end" name="activity_date_end" type="date" class="mt-1 block w-full" :value="old('activity_date_end', $letter->activity_date_end?->format('Y-m-d'))" />
            <x-input-error :messages="$errors->get('activity_date_end')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="location" value="Tempat Kegiatan" />
            <x-text-input id="location" name="location" type="text" class="mt-1 block w-full" :value="old('location', $letter->location)" />
            <x-input-error :messages="$errors->get('location')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="content_description" value="Deskripsi / Tujuan Kegiatan" />
        <textarea id="content_description" name="content[description]" rows="5" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('content.description', $content['description'] ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('content.description')" class="mt-2" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="content_person_in_charge" value="Penanggung Jawab" />
            <x-text-input id="content_person_in_charge" name="content[person_in_charge]" type="text" class="mt-1 block w-full" :value="old('content.person_in_charge', $content['person_in_charge'] ?? '')" required />
            <x-input-error :messages="$errors->get('content.person_in_charge')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="content_participants" value="Peserta / Jumlah Peserta (opsional)" />
            <x-text-input id="content_participants" name="content[participants]" type="text" class="mt-1 block w-full" :value="old('content.participants', $content['participants'] ?? '')" />
            <x-input-error :messages="$errors->get('content.participants')" class="mt-2" />
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="content_amount" value="Jumlah Anggaran / Dana (Rp, opsional)" />
            <x-text-input id="content_amount" name="content[amount]" type="number" min="0" step="any" class="mt-1 block w-full" :value="old('content.amount', $content['amount'] ?? '')" />
            <x-input-error :messages="$errors->get('content.amount')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="content_students" value="Daftar Siswa untuk Dispensasi (opsional, satu per baris)" />
            <textarea id="content_students" name="content[students]" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('content.students', $content['students'] ?? '') }}</textarea>
            <x-input-error :messages="$errors->get('content.students')" class="mt-2" />
        </div>
    </div>
</div>
