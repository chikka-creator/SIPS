<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-ink leading-tight">Organisasi</h2>
            @can('create', \App\Models\Organization::class)
                <a href="{{ route('organizations.create') }}" class="rounded bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-brand-hover">Tambah Organisasi</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-shell mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">

            <div class="bg-white overflow-hidden sm:rounded">
                <div class="p-6">
                    @if($organizations->isEmpty())
                        <p class="text-sm text-muted">Belum ada organisasi.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="data-table min-w-full divide-y divide-line text-sm">
                                <thead>
                                    <tr class="text-left text-muted">
                                        <th class="py-2 pr-4 font-medium">Nama</th>
                                        <th class="py-2 pr-4 font-medium">Tipe</th>
                                        <th class="py-2 pr-4 font-medium">Kode</th>
                                        <th class="py-2 pr-4 font-medium">Pembina</th>
                                        <th class="py-2 pr-4 font-medium">Surat</th>
                                        <th class="py-2 pr-4 font-medium">Status</th>
                                        <th class="py-2 font-medium"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($organizations as $organization)
                                        <tr>
                                            <td class="py-2 pr-4 font-medium text-ink">{{ $organization->name }}</td>
                                            <td class="py-2 pr-4 text-muted">{{ $organization->type->label() }}</td>
                                            <td class="py-2 pr-4 text-muted">{{ $organization->code }}</td>
                                            <td class="py-2 pr-4 text-muted">
                                                @forelse($organization->pembina as $pembina)
                                                    {{ $pembina->name }}@unless($loop->last), @endunless
                                                @empty
                                                    <span class="text-muted">Belum ada</span>
                                                @endforelse
                                            </td>
                                            <td class="py-2 pr-4 text-muted">{{ $organization->letters_count }}</td>
                                            <td class="py-2 pr-4">
                                                @if($organization->is_active)
                                                    <span class="inline-flex rounded-sm bg-[#DDEEE3] px-2 text-xs font-medium text-[#1F5A3B]">Aktif</span>
                                                @else
                                                    <span class="inline-flex rounded-sm bg-[#ECEEEC] px-2 text-xs font-medium text-[#4A5458]">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td class="py-2">
                                                @can('update', $organization)
                                                    <a href="{{ route('organizations.edit', $organization) }}" class="font-medium text-brand hover:text-brand-hover">Ubah</a>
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
