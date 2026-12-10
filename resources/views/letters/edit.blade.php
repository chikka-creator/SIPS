<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Ubah Surat</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('letters.update', $letter) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @include('letters._form')
                    <div class="mt-6 flex items-center justify-end gap-3">
                        <a href="{{ route('letters.show', $letter) }}" class="text-sm text-gray-600 underline">Batal</a>
                        <x-primary-button>Simpan Perubahan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
