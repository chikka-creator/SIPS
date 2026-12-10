<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Buat Surat Baru</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-600 mb-5">Pilih mode formulir + template atau upload file. Surat tersimpan sebagai <strong>draft</strong> — periksa kembali sebelum mengajukan.</p>
                <form method="POST" action="{{ route('letters.store') }}" enctype="multipart/form-data">
                    @csrf
                    @include('letters._form')
                    <div class="mt-6 flex items-center justify-end gap-3">
                        <a href="{{ route('letters.index') }}" class="text-sm text-gray-600 underline">Batal</a>
                        <x-primary-button>Simpan Draft</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
