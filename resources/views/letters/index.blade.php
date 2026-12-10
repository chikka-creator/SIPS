<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-ink">Surat</h2>
            @can('create', \App\Models\Letter::class)
                <a href="{{ route('letters.create') }}" class="inline-flex h-9 items-center rounded bg-brand px-4 text-sm font-medium text-white hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Buat surat</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-shell mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">

            <form method="GET" action="{{ route('letters.index') }}" class="bg-white border border-line sm:rounded p-4 space-y-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-auto">
                        <x-input-label for="status" value="Status" />
                        <select id="status" name="status" class="mt-1 block h-10 w-full rounded border border-line bg-surface px-2 text-sm text-ink focus:border-brand focus:ring-brand focus:outline-none">
                            <option value="">Semua status</option>
                            @foreach($statuses as $statusOption)
                                <option value="{{ $statusOption->value }}" @selected($selectedStatus === $statusOption->value)>{{ $statusOption->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-auto">
                        <x-input-label for="organization_id" value="Organisasi" />
                        <select id="organization_id" name="organization_id" class="mt-1 block h-10 w-full rounded border border-line bg-surface px-2 text-sm text-ink focus:border-brand focus:ring-brand focus:outline-none">
                            <option value="">Semua organisasi</option>
                            @foreach($organizations as $organization)
                                <option value="{{ $organization->id }}" @selected((string) request('organization_id') === (string) $organization->id)>{{ $organization->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-auto">
                        <x-input-label for="letter_type_id" value="Jenis Surat" />
                        <select id="letter_type_id" name="letter_type_id" class="mt-1 block h-10 w-full rounded border border-line bg-surface px-2 text-sm text-ink focus:border-brand focus:ring-brand focus:outline-none">
                            <option value="">Semua jenis</option>
                            @foreach($letterTypes as $type)
                                <option value="{{ $type->id }}" @selected((string) request('letter_type_id') === (string) $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-auto">
                        <x-input-label for="date_from" value="Dibuat dari" />
                        <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block" :value="request('date_from')" />
                    </div>
                    <div class="w-full sm:w-auto">
                        <x-input-label for="date_to" value="Sampai" />
                        <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block" :value="request('date_to')" />
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <x-input-label for="q" value="Cari judul" />
                        <x-text-input id="q" name="q" type="text" class="mt-1 block w-full" :value="request('q')" placeholder="Kata kunci judul kegiatan" />
                    </div>
                    <x-primary-button>Filter</x-primary-button>
                    <a href="{{ route('letters.export', request()->query()) }}" class="inline-flex h-9 items-center rounded border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Ekspor CSV</a>
                </div>
            </form>

            <div class="overflow-hidden rounded border border-line bg-surface">
                <div class="p-5 sm:p-6">
                    @if($letters->isEmpty())
                        <p class="text-sm text-muted">Belum ada surat yang dapat Anda lihat.
                            @can('create', \App\Models\Letter::class)
                                <a href="{{ route('letters.create') }}" class="font-medium text-brand hover:underline">Buat surat pertama</a>.
                            @endcan
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="data-table min-w-full text-sm">
                                <thead>
                                    <tr class="border-b border-line text-left text-[13px] text-muted">
                                        <th class="py-2 pr-4 font-medium">Judul kegiatan</th>
                                        <th class="py-2 pr-4 font-medium">Jenis</th>
                                        <th class="py-2 pr-4 font-medium">Organisasi</th>
                                        <th class="py-2 pr-4 font-medium">Tanggal kegiatan</th>
                                        <th class="py-2 pr-4 font-medium">Status</th>
                                        <th class="py-2 pr-4 font-medium">Diperbarui</th>
                                        <th class="py-2 font-medium"><span class="sr-only">Aksi</span></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($letters as $letter)
                                        <tr class="hover:bg-[#F7F8F6]">
                                            <td class="py-3 pr-4 font-medium text-ink"><a href="{{ route('letters.show', $letter) }}" class="text-brand hover:underline">{{ $letter->title }}</a></td>
                                            <td class="py-3 pr-4 text-ink">
                                                {{ $letter->letterType?->name }}
                                                @if($letter->letterType?->requires_principal)
                                                    <span class="ms-1 inline-flex h-6 items-center rounded-sm bg-[#E7E4F0] px-2 text-xs font-medium text-[#4B4278]">+ Kepsek</span>
                                                @endif
                                                @if($letter->mode->value === 'upload')
                                                    <span class="ms-1 inline-flex h-6 items-center rounded-sm bg-[#E2EAF4] px-2 text-xs font-medium text-[#2D4A75]">Unggah file</span>
                                                @endif
                                            </td>
                                            <td class="py-3 pr-4 text-muted">{{ $letter->organization?->name }}</td>
                                            <td class="py-3 pr-4 text-muted">{{ $letter->activity_date_start?->translatedFormat('d F Y') ?? '-' }}</td>
                                            <td class="py-3 pr-4"><x-status-badge :status="$letter->status" /></td>
                                            <td class="py-3 pr-4 text-muted">{{ $letter->updated_at?->translatedFormat('d F Y') }}</td>
                                            <td class="py-3">
                                                <a href="{{ route('letters.show', $letter) }}" class="font-medium text-brand hover:underline">Detail</a>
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
