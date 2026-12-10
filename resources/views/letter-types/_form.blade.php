@php
    $schemaJson = old('form_schema_json', $letterType->exists && $letterType->form_schema ? json_encode($letterType->form_schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '');
    $selectedTemplate = old('template_view', $letterType->template_view);
@endphp

<div class="space-y-5">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="name" value="Nama Jenis Surat" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $letterType->name)" required />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="code" value="Kode Jenis Surat" />
            <x-text-input id="code" name="code" type="text" class="mt-1 block w-full uppercase" :value="old('code', $letterType->code)" required maxlength="20" />
            <p class="mt-1 text-xs text-muted">Dipakai pada nomor surat, mis. `IZN`. Huruf besar.</p>
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="template_view" value="Template Blade (mode formulir)" />
        <select id="template_view" name="template_view" class="mt-1 block w-full rounded border-line focus:border-brand focus:ring-brand">
            @foreach($templateOptions as $value => $label)
                <option value="{{ $value }}" @selected($selectedTemplate === $value)>{{ $label }}{{ $value !== '' ? " — {$value}" : '' }}</option>
            @endforeach
            @if($selectedTemplate && ! array_key_exists($selectedTemplate, $templateOptions))
                <option value="{{ $selectedTemplate }}" selected>{{ $selectedTemplate }} (kustom)</option>
            @endif
        </select>
        <x-input-error :messages="$errors->get('template_view')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="form_schema_json" value="Skema Form Tambahan (JSON, opsional)" />
        <textarea id="form_schema_json" name="form_schema_json" rows="5" class="mt-1 block w-full rounded border-line font-mono text-sm focus:border-brand focus:ring-brand" placeholder='[{"name":"description","label":"Deskripsi","type":"textarea"}]'>{{ $schemaJson }}</textarea>
        <p class="mt-1 text-xs text-muted">Kosongkan bila tidak ada field tambahan. Field umum surat tetap memakai form bawaan.</p>
        <x-input-error :messages="$errors->get('form_schema_json')" class="mt-2" />
    </div>

    <div class="space-y-3">
        <label class="flex items-start gap-3 rounded border border-purple-200 bg-purple-50 px-4 py-3">
            <input type="hidden" name="requires_principal" value="0">
            <input type="checkbox" name="requires_principal" value="1" @checked(old('requires_principal', $letterType->requires_principal)) class="mt-0.5 rounded border-line text-brand focus:ring-brand">
            <span>
                <span class="block text-sm font-medium text-ink">Perlu ACC Kepala Sekolah</span>
                <span class="block text-xs text-muted">Bila dicentang, setelah ACC Waka surat diteruskan ke Kepala Sekolah (`diajukan_ke_kepsek`) dan baru disetujui setelah ACC Kepala Sekolah.</span>
            </span>
        </label>

        <label class="flex items-center gap-3">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $letterType->is_active)) class="rounded border-line text-brand focus:ring-brand">
            <span class="text-sm text-ink">Jenis surat aktif (dapat dipilih saat membuat surat)</span>
        </label>
    </div>
</div>
