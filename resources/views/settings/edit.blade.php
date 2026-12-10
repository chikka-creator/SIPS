<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-ink leading-tight">Pengaturan Sekolah</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">

            <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="bg-white border border-line sm:rounded p-6 space-y-5">
                    <h3 class="text-base font-semibold text-ink">Identitas Sekolah</h3>

                    <div>
                        <x-input-label for="school_name" value="Nama Sekolah" />
                        <x-text-input id="school_name" name="school_name" type="text" class="mt-1 block w-full" :value="old('school_name', $values['school_name'] ?? '')" required />
                        <x-input-error :messages="$errors->get('school_name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="school_address" value="Alamat Sekolah" />
                        <textarea id="school_address" name="school_address" rows="3" class="mt-1 block w-full rounded border-line focus:border-brand focus:ring-brand">{{ old('school_address', $values['school_address'] ?? '') }}</textarea>
                        <x-input-error :messages="$errors->get('school_address')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="letter_number_format" value="Format Nomor Surat" />
                        <x-text-input id="letter_number_format" name="letter_number_format" type="text" class="mt-1 block w-full" :value="old('letter_number_format', $values['letter_number_format'] ?? '')" required />
                        <p class="mt-1 text-xs text-muted">Placeholder yang tersedia: urut, kode_jenis, kode_org, bulan_romawi, dan tahun (ditulis di dalam kurung kurawal, contoh {urut}).</p>
                        <x-input-error :messages="$errors->get('letter_number_format')" class="mt-2" />
                    </div>
                </div>

                <div class="bg-white border border-line sm:rounded p-6 space-y-5">
                    <h3 class="text-base font-semibold text-ink">Kop Surat</h3>
                    <p class="text-sm text-muted">Saat ini memakai gambar placeholder. Unggah file asli (PNG/JPG, maks 2 MB) untuk menggantinya.</p>

                    @if(!empty($values['kop_surat_path']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($values['kop_surat_path']))
                        <img src="{{ asset('storage/'.$values['kop_surat_path']) }}" alt="Kop surat saat ini" class="max-h-28 w-auto rounded border border-line">
                    @endif

                    <div>
                        <x-input-label for="kop_surat" value="Unggah Kop Surat Baru" />
                        <input id="kop_surat" name="kop_surat" type="file" accept="image/png,image/jpeg" class="mt-1 block w-full text-sm text-ink">
                        <x-input-error :messages="$errors->get('kop_surat')" class="mt-2" />
                    </div>
                </div>

                <div class="bg-white border border-line sm:rounded p-6 space-y-5">
                    <h3 class="text-base font-semibold text-ink">Waka Kesiswaan</h3>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="waka_name" value="Nama Waka Kesiswaan" />
                            <x-text-input id="waka_name" name="waka_name" type="text" class="mt-1 block w-full" :value="old('waka_name', $values['waka_name'] ?? '')" />
                            <x-input-error :messages="$errors->get('waka_name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="waka_nip" value="NIP Waka Kesiswaan" />
                            <x-text-input id="waka_nip" name="waka_nip" type="text" class="mt-1 block w-full" :value="old('waka_nip', $values['waka_nip'] ?? '')" />
                            <x-input-error :messages="$errors->get('waka_nip')" class="mt-2" />
                        </div>
                    </div>

                    @if(!empty($values['waka_signature_path']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($values['waka_signature_path']))
                        <img src="{{ asset('storage/'.$values['waka_signature_path']) }}" alt="Tanda tangan Waka saat ini" class="max-h-24 w-auto rounded border border-line bg-white">
                    @endif

                    <div>
                        <x-input-label for="waka_signature" value="Unggah Tanda Tangan Waka Baru" />
                        <input id="waka_signature" name="waka_signature" type="file" accept="image/png,image/jpeg" class="mt-1 block w-full text-sm text-ink">
                        <x-input-error :messages="$errors->get('waka_signature')" class="mt-2" />
                    </div>
                </div>

                <div class="bg-white border border-line sm:rounded p-6 space-y-5">
                    <h3 class="text-base font-semibold text-ink">Kepala Sekolah</h3>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="kepsek_name" value="Nama Kepala Sekolah" />
                            <x-text-input id="kepsek_name" name="kepsek_name" type="text" class="mt-1 block w-full" :value="old('kepsek_name', $values['kepsek_name'] ?? '')" />
                            <x-input-error :messages="$errors->get('kepsek_name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="kepsek_nip" value="NIP Kepala Sekolah" />
                            <x-text-input id="kepsek_nip" name="kepsek_nip" type="text" class="mt-1 block w-full" :value="old('kepsek_nip', $values['kepsek_nip'] ?? '')" />
                            <x-input-error :messages="$errors->get('kepsek_nip')" class="mt-2" />
                        </div>
                    </div>

                    @if(!empty($values['kepsek_signature_path']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($values['kepsek_signature_path']))
                        <img src="{{ asset('storage/'.$values['kepsek_signature_path']) }}" alt="Tanda tangan Kepala Sekolah saat ini" class="max-h-24 w-auto rounded border border-line bg-white">
                    @endif

                    <div>
                        <x-input-label for="kepsek_signature" value="Unggah Tanda Tangan Kepala Sekolah Baru" />
                        <input id="kepsek_signature" name="kepsek_signature" type="file" accept="image/png,image/jpeg" class="mt-1 block w-full text-sm text-ink">
                        <x-input-error :messages="$errors->get('kepsek_signature')" class="mt-2" />
                    </div>
                </div>

                <div class="flex justify-end">
                    <x-primary-button>Simpan Pengaturan</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
