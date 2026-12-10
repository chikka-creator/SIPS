<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Surat</h2>
            @can('create', \App\Models\Letter::class)
                <a href="{{ route('letters.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Buat Surat</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">
            @if(session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <form method="GET" action="{{ route('letters.index') }}" class="bg-white shadow-sm sm:rounded-lg p-4 space-y-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="status" value="Status" />
                        <select id="status" name="status" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Semua status</option>
                            @foreach($statuses as $statusOption)
                                <option value="{{ $statusOption->value }}" @selected($selectedStatus === $statusOption->value)>{{ $statusOption->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="organization_id" value="Organisasi" />
                        <select id="organization_id" name="organization_id" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Semua organisasi</option>
                            @foreach($organizations as $organization)
                                <option value="{{ $organization->id }}" @selected((string) request('organization_id') === (string) $organization->id)>{{ $organization->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="letter_type_id" value="Jenis Surat" />
                        <select id="letter_type_id" name="letter_type_id" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Semua jenis</option>
                            @foreach($letterTypes as $type)
                                <option value="{{ $type->id }}" @selected((string) request('letter_type_id') === (string) $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="date_from" value="Dibuat dari" />
                        <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block" :value="request('date_from')" />
                    </div>
                    <div>
                        <x-input-label for="date_to" value="Sampai" />
                        <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block" :value="request('date_to')" />
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <x-input-label for="q" value="Cari judul" />
                        <x-text-input id="q" name="q" type="text" class="mt-1 block w-full" :value="request('q')" placeholder="Kata kunci judul kegiatan" />
                    </div>
                    <x-primary-button>Filter</x-primary-button>
                    <a href="{{ route('letters.export', request()->query()) }}" class="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm ring-1 ring-gray-300 hover:bg-gray-50">Ekspor CSV</a>
                </div>
            </form>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if($letters->isEmpty())
                        <p class="text-sm text-gray-600">Belum ada surat yang dapat Anda lihat.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left text-gray-500">
                                        <th class="py-2 pr-4 font-medium">Judul</th>
                                        <th class="py-2 pr-4 font-medium">Organisasi</th>
                                        <th class="py-2 pr-4 font-medium">Jenis</th>
                                        <th class="py-2 pr-4 font-medium">Status</th>
                                        <th class="py-2 pr-4 font-medium">Tgl. Kegiatan</th>
                                        <th class="py-2 pr-4 font-medium">Pembuat</th>
                                        <th class="py-2 font-medium"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($letters as $letter)
                                        <tr>
                                            <td class="py-2 pr-4 font-medium text-gray-900">{{ $letter->title }}</td>
                                            <td class="py-2 pr-4 text-gray-600">{{ $letter->organization?->name }}</td>
                                            <td class="py-2 pr-4 text-gray-600">
                                                {{ $letter->letterType?->name }}
                                                @if($letter->letterType?->requires_principal)
                                                    <span class="ms-1 rounded-full bg-purple-100 px-2 py-0.5 text-xs text-purple-800">+ Kepsek</span>
                                                @endif
                                                @if($letter->mode->value === 'upload')
                                                    <span class="ms-1 rounded-full bg-sky-100 px-2 py-0.5 text-xs text-sky-800">Upload</span>
                                                @endif
                                            </td>
                                            <td class="py-2 pr-4">
                                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $letter->status->badgeClass() }}">{{ $letter->status->label() }}</span>
                                            </td>
                                            <td class="py-2 pr-4 text-gray-600">{{ $letter->activity_date_start?->format('d-m-Y') ?? '-' }}</td>
                                            <td class="py-2 pr-4 text-gray-600">{{ $letter->creator?->name }}</td>
                                            <td class="py-2">
                                                <a href="{{ route('letters.show', $letter) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Detail</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">{{ $letters->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
