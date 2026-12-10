<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-ink leading-tight">Jenis Surat</h2>
            @can('create', \App\Models\LetterType::class)
                <a href="{{ route('letter-types.create') }}" class="rounded bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-brand-hover">Tambah Jenis Surat</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-shell mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">

            <div class="bg-white overflow-hidden sm:rounded">
                <div class="p-6">
                    @if($letterTypes->isEmpty())
                        <p class="text-sm text-muted">Belum ada jenis surat.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="data-table min-w-full divide-y divide-line text-sm">
                                <thead>
                                    <tr class="text-left text-muted">
                                        <th class="py-2 pr-4 font-medium">Nama</th>
                                        <th class="py-2 pr-4 font-medium">Kode</th>
                                        <th class="py-2 pr-4 font-medium">Template</th>
                                        <th class="py-2 pr-4 font-medium">Perlu Kepala Sekolah</th>
                                        <th class="py-2 pr-4 font-medium">Surat</th>
                                        <th class="py-2 pr-4 font-medium">Status</th>
                                        <th class="py-2 font-medium"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($letterTypes as $type)
                                        <tr>
                                            <td class="py-2 pr-4 font-medium text-ink">{{ $type->name }}</td>
                                            <td class="py-2 pr-4 text-muted">{{ $type->code }}</td>
                                            <td class="py-2 pr-4 text-muted">{{ $type->template_view ?? '-' }}</td>
                                            <td class="py-2 pr-4">
                                                @if($type->requires_principal)
                                                    <span class="inline-flex rounded-sm bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800 ring-1 ring-inset ring-purple-300">Ya</span>
                                                @else
                                                    <span class="text-muted">Tidak</span>
                                                @endif
                                            </td>
                                            <td class="py-2 pr-4 text-muted">{{ $type->letters_count }}</td>
                                            <td class="py-2 pr-4">
                                                @if($type->is_active)
                                                    <span class="inline-flex rounded-sm bg-[#DDEEE3] px-2 text-xs font-medium text-[#1F5A3B]">Aktif</span>
                                                @else
                                                    <span class="inline-flex rounded-sm bg-[#ECEEEC] px-2 text-xs font-medium text-[#4A5458]">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td class="py-2">
                                                @can('update', $type)
                                                    <a href="{{ route('letter-types.edit', $type) }}" class="font-medium text-brand hover:text-brand-hover">Ubah</a>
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
