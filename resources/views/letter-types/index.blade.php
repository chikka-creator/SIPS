<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Jenis Surat</h2>
            @can('create', \App\Models\LetterType::class)
                <a href="{{ route('letter-types.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Tambah Jenis Surat</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">
            @if(session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if($letterTypes->isEmpty())
                        <p class="text-sm text-gray-600">Belum ada jenis surat.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left text-gray-500">
                                        <th class="py-2 pr-4 font-medium">Nama</th>
                                        <th class="py-2 pr-4 font-medium">Kode</th>
                                        <th class="py-2 pr-4 font-medium">Template</th>
                                        <th class="py-2 pr-4 font-medium">Perlu Kepala Sekolah</th>
                                        <th class="py-2 pr-4 font-medium">Surat</th>
                                        <th class="py-2 pr-4 font-medium">Status</th>
                                        <th class="py-2 font-medium"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($letterTypes as $type)
                                        <tr>
                                            <td class="py-2 pr-4 font-medium text-gray-900">{{ $type->name }}</td>
                                            <td class="py-2 pr-4 text-gray-600">{{ $type->code }}</td>
                                            <td class="py-2 pr-4 text-gray-600">{{ $type->template_view ?? '-' }}</td>
                                            <td class="py-2 pr-4">
                                                @if($type->requires_principal)
                                                    <span class="inline-flex rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800 ring-1 ring-inset ring-purple-300">Ya</span>
                                                @else
                                                    <span class="text-gray-400">Tidak</span>
                                                @endif
                                            </td>
                                            <td class="py-2 pr-4 text-gray-600">{{ $type->letters_count }}</td>
                                            <td class="py-2 pr-4">
                                                @if($type->is_active)
                                                    <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 ring-1 ring-inset ring-green-300">Aktif</span>
                                                @else
                                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-300">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td class="py-2">
                                                @can('update', $type)
                                                    <a href="{{ route('letter-types.edit', $type) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Ubah</a>
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
