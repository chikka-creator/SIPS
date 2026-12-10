@php
    $isEdit = $user->exists;
    $selectedOrgIds = collect(old('organization_ids', $selectedOrganizationIds ?? []))->map(fn ($id) => (int) $id);
    $currentPosition = $user->organizations->first()?->pivot?->position;
@endphp

<div class="space-y-5">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="name" value="Nama Lengkap" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="role" value="Role" />
            <select id="role" name="role" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="username" value="Username (untuk login)" />
            <x-text-input id="username" name="username" type="text" class="mt-1 block w-full" :value="old('username', $user->username)" required />
            <p class="mt-1 text-xs text-gray-500">Huruf, angka, titik, garis bawah/strip. Harus unik.</p>
            <x-input-error :messages="$errors->get('username')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" :value="$isEdit ? 'Kata Sandi Baru (kosongkan bila tidak diubah)' : 'Kata Sandi'" />
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="nip" value="NIP (guru, opsional)" />
            <x-text-input id="nip" name="nip" type="text" class="mt-1 block w-full" :value="old('nip', $user->nip)" />
            <x-input-error :messages="$errors->get('nip')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="phone" value="Telepon (opsional)" />
            <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $user->phone)" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>
    </div>

    <div>
        <span class="text-sm font-medium text-gray-700">Organisasi</span>
        <p class="mt-1 text-xs text-gray-500">Centang organisasi tempat user ini bertugas, lalu pilih posisi yang berlaku untuk semua organisasi terpilih. Bila posisi dikosongkan: pembina OSIS/ekskul otomatis Pembina, lainnya Pengurus.</p>
        @if($organizations->isEmpty())
            <p class="mt-2 text-sm text-gray-500">Belum ada organisasi aktif.</p>
        @else
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach($organizations as $organization)
                    <label class="flex items-start gap-3 rounded-md border border-gray-200 px-3 py-2">
                        <input type="checkbox" name="organization_ids[]" value="{{ $organization->id }}" @checked($selectedOrgIds->contains($organization->id)) class="mt-0.5 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span class="text-sm text-gray-800">{{ $organization->name }} <span class="text-xs text-gray-400">({{ $organization->code }})</span></span>
                    </label>
                @endforeach
            </div>
        @endif
        <x-input-error :messages="$errors->get('organization_ids')" class="mt-2" />
        <x-input-error :messages="$errors->get('organization_ids.*')" class="mt-2" />
    </div>

    <div class="max-w-xs">
        <x-input-label for="organization_position" value="Posisi di Organisasi" />
        <select id="organization_position" name="organization_position" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">(Otomatis sesuai role)</option>
            <option value="pembina" @selected(old('organization_position', $currentPosition) === 'pembina')>Pembina</option>
            <option value="pengurus" @selected(old('organization_position', $currentPosition) === 'pengurus')>Pengurus</option>
        </select>
        <x-input-error :messages="$errors->get('organization_position')" class="mt-2" />
    </div>

    <label class="flex items-center gap-3">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
        <span class="text-sm text-gray-700">Akun aktif (bisa login)</span>
    </label>
</div>
