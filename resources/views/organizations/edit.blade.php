<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-ink leading-tight">Ubah Organisasi</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0">
            <div class="bg-white border border-line sm:rounded p-6">
                <form method="POST" action="{{ route('organizations.update', $organization) }}">
                    @csrf
                    @method('PUT')
                    @include('organizations._form')
                    <div class="mt-6 flex items-center justify-end gap-3">
                        <a href="{{ route('organizations.index') }}" class="text-sm text-muted underline">Batal</a>
                        <x-primary-button>Simpan Perubahan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
