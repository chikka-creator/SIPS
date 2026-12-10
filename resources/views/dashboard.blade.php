<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Dashboard
            </h2>
            <span class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-medium text-indigo-800 ring-1 ring-inset ring-indigo-300">
                {{ $roleLabel }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6 px-4 sm:px-0">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <p class="text-lg font-semibold text-gray-900">Halo, {{ $user->name }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ $roleDescription }}</p>

                    @if($organizations->isNotEmpty())
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach($organizations as $organization)
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-300">
                                    {{ $organization->name }} &middot; {{ $organization->pivot->position === 'pembina' ? 'Pembina' : 'Pengurus' }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div>
                <h3 class="text-base font-semibold text-gray-900">Ringkasan Surat</h3>
                <p class="text-sm text-gray-500">Jumlah surat yang dapat Anda lihat, dikelompokkan menurut status.</p>

                <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
                    @foreach($statuses as $status)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $status->badgeClass() }}">
                                    {{ $status->label() }}
                                </span>
                                <p class="mt-3 text-3xl font-bold text-gray-900">{{ $statusCounts[$status->value] ?? 0 }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-base font-semibold text-gray-900">Surat Terbaru</h3>

                    @if($recentLetters->isEmpty())
                        <p class="mt-3 text-sm text-gray-600">
                            Belum ada surat yang dapat Anda lihat.
                        </p>
                    @else
                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left text-gray-500">
                                        <th class="py-2 pr-4 font-medium">Judul</th>
                                        <th class="py-2 pr-4 font-medium">Organisasi</th>
                                        <th class="py-2 pr-4 font-medium">Jenis</th>
                                        <th class="py-2 pr-4 font-medium">Status</th>
                                        <th class="py-2 font-medium">Dibuat</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($recentLetters as $letter)
                                        <tr>
                                            <td class="py-2 pr-4 font-medium text-gray-900"><a href="{{ route('letters.show', $letter) }}" class="text-indigo-700 hover:underline">{{ $letter->title }}</a></td>
                                            <td class="py-2 pr-4 text-gray-600">{{ $letter->organization?->name }}</td>
                                            <td class="py-2 pr-4 text-gray-600">{{ $letter->letterType?->name }}</td>
                                            <td class="py-2 pr-4">
                                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $letter->status->badgeClass() }}">
                                                    {{ $letter->status->label() }}
                                                </span>
                                            </td>
                                            <td class="py-2 text-gray-600">{{ $letter->created_at?->format('d-m-Y') }}</td>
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
