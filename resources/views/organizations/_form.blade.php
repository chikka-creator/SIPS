@php
    $isWaka = auth()->user()->hasRole(\App\Enums\UserRole::WakaKesiswaan);
    $selectedType = old('type', $organization->type?->value ?? 'ekskul');
    $selectedPembina = collect(old('pembina_user_ids', $selectedPembinaIds ?? []))->map(fn ($id) => (int) $id);
@endphp

<div class="space-y-5">
    <div>
        <x-input-label for="name" value="Nama Organisasi" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $organization->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="type" value="Tipe Organisasi" />
            @if($isWaka)
                <div class="mt-1 rounded-md bg-gray-50 px-3 py-2 text-sm text-gray-700 ring-1 ring-gray-300">Ekstrakurikuler</div>
                <input type="hidden" name="type" value="ekskul">
            @else
                <select id="type" name="type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="osis" @selected($selectedType === 'osis')>OSIS</option>
                    <option value="ekskul" @selected($selectedType === 'ekskul')>Ekstrakurikuler</option>
                </select>
            @endif
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="code" value="Kode Organisasi" />
            <x-text-input id="code" name="code" type="text" class="mt-1 block w-full uppercase" :value="old('code', $organization->code)" required maxlength="20" />
            <p class="mt-1 text-xs text-gray-500">Dipakai pada nomor surat, mis. `OSIS`, `ITC`. Huruf besar, tanpa spasi.</p>
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="description" value="Deskripsi (opsional)" />
        <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $organization->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div>
        <span class="text-sm font-medium text-gray-700">Tugaskan Pembina</span>
        <p class="mt-1 text-xs text-gray-500">Centang user yang menjadi pembina organisasi ini. Pembina ekskul akan dapat membuat surat untuk organisasi ini. Akun user dibuat oleh admin.</p>

        @if($pembinaCandidates->isEmpty())
            <p class="mt-3 text-sm text-gray-500">Belum ada user calon pembina yang aktif.</p>
        @else
            <div class="mt-3 space-y-2">
                @foreach($pembinaCandidates as $candidate)
                    <label class="flex items-start gap-3 rounded-md border border-gray-200 px-3 py-2">
                        <input type="checkbox" name="pembina_user_ids[]" value="{{ $candidate->id }}" @checked($selectedPembina->contains($candidate->id)) class="mt-0.5 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span>
                            <span class="block text-sm font-medium text-gray-900">{{ $candidate->name }}</span>
                            <span class="block text-xs text-gray-500">{{ $candidate->role->label() }} &middot; {{ $candidate->email }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif
        <x-input-error :messages="$errors->get('pembina_user_ids')" class="mt-2" />
        <x-input-error :messages="$errors->get('pembina_user_ids.*')" class="mt-2" />
    </div>

    <label class="flex items-center gap-3">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $organization->is_active)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
        <span class="text-sm text-gray-700">Organisasi aktif</span>
    </label>
</div>
