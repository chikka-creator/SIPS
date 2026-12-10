<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-ink">Dashboard</h2>
    </x-slot>

    @php
        $activityPhrases = [
            'submit' => 'mengajukan surat',
            'resubmit' => 'mengajukan ulang surat',
            'forward' => 'meneruskan surat',
            'approve' => 'menyetujui surat',
            'revise' => 'meminta revisi surat',
            'reject' => 'menolak surat',
            'print' => 'mencetak surat',
        ];
    @endphp

    <div class="mx-auto w-full max-w-shell px-4 py-6 sm:px-6">
        <div class="mb-6">
            <p class="text-base font-semibold text-ink">Halo, {{ $user->name }}</p>
            <p class="mt-1 text-sm text-muted">{{ $roleDescription }}</p>
            <p class="mt-1 text-sm text-muted">Role: <span class="font-medium text-ink">{{ $roleLabel }}</span></p>
            @if($organizations->isNotEmpty())
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach($organizations as $organization)
                        <span class="inline-flex items-center rounded-sm border border-line bg-surface px-2 py-1 text-xs font-medium text-ink">
                            {{ $organization->name }}, {{ $organization->pivot->position === 'pembina' ? 'Pembina' : 'Pengurus' }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-6">
            {{-- Pekerjaan yang menunggu --}}
            <section class="rounded border border-line bg-surface p-5 sm:p-6" aria-label="Menunggu Anda">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-ink">Menunggu Anda</h3>
                        <p class="mt-0.5 text-sm text-muted">{{ $pendingLabel }}</p>
                    </div>
                    @if($pendingQueueStatus && $pendingLetters->isNotEmpty())
                        <a href="{{ route('letters.index', ['status' => $pendingQueueStatus]) }}" class="text-sm font-medium text-brand hover:underline">Lihat antrean</a>
                    @endif
                </div>

                @if($pendingLetters->isEmpty())
                    <p class="mt-4 text-sm text-muted">{{ $pendingEmptyText }}</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="data-table min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-line text-left text-[13px] text-muted">
                                    <th class="py-2 pr-4 font-medium">Judul kegiatan</th>
                                    <th class="py-2 pr-4 font-medium">Organisasi</th>
                                    <th class="py-2 pr-4 font-medium">Status</th>
                                    <th class="py-2 pr-4 font-medium">Pembuat</th>
                                    <th class="py-2 font-medium">Menunggu sejak</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach($pendingLetters as $letter)
                                    <tr class="hover:bg-[#F7F8F6]">
                                        <td class="py-3 pr-4 font-medium text-ink"><a href="{{ route('letters.show', $letter) }}" class="text-brand hover:underline">{{ $letter->title }}</a></td>
                                        <td class="py-3 pr-4 text-ink">{{ $letter->organization?->name }}</td>
                                        <td class="py-3 pr-4"><x-status-badge :status="$letter->status" /></td>
                                        <td class="py-3 pr-4 text-muted">{{ $letter->creator?->name }}</td>
                                        <td class="py-3 text-muted">{{ $letter->submitted_at?->translatedFormat('d F Y') ?? $letter->created_at?->translatedFormat('d F Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Ringkasan satu baris --}}
            <section class="rounded border border-line bg-surface px-2 py-3" aria-label="Ringkasan surat per status">
                <div class="flex flex-wrap">
                    @foreach($statuses as $index => $status)
                        <a href="{{ route('letters.index', ['status' => $status->value]) }}" class="min-w-28 flex-1 rounded-sm border-line px-4 py-2 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-brand md:border-l md:first:border-l-0">
                            <span class="block text-lg font-semibold leading-tight text-ink">{{ $statusCounts[$status->value] ?? 0 }}</span>
                            <span class="block text-xs text-muted">{{ $status->label() }}</span>
                        </a>
                    @endforeach
                </div>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                {{-- Aktivitas terbaru --}}
                <section class="min-w-0 rounded border border-line bg-surface p-5 sm:p-6" aria-label="Aktivitas terbaru">
                    <h3 class="text-base font-semibold text-ink">Aktivitas terbaru</h3>
                    @if($recentActivity->isEmpty())
                        <p class="mt-3 text-sm text-muted">Belum ada aktivitas persetujuan.</p>
                    @else
                        <ul class="mt-3 divide-y divide-line">
                            @foreach($recentActivity as $activity)
                                <li class="py-3 text-sm">
                                    <span class="font-medium text-ink">{{ $activity->actor?->name }}</span>
                                    <span class="text-ink">{{ $activityPhrases[$activity->action->value] ?? $activity->action->label() }}</span>
                                    <a href="{{ route('letters.show', $activity->letter) }}" class="font-medium text-brand hover:underline">{{ $activity->letter?->title }}</a>
                                    <span class="block text-xs text-muted">{{ $activity->created_at?->diffForHumans() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Surat terbaru --}}
                <section class="min-w-0 rounded border border-line bg-surface p-5 sm:p-6" aria-label="Surat terbaru">
                    <h3 class="text-base font-semibold text-ink">Surat terbaru</h3>
                    @if($recentLetters->isEmpty())
                        <p class="mt-3 text-sm text-muted">Belum ada surat yang dapat Anda lihat.</p>
                    @else
                        <ul class="mt-3 divide-y divide-line">
                            @foreach($recentLetters as $letter)
                                <li class="flex items-center justify-between gap-3 py-3 text-sm">
                                    <span class="min-w-0">
                                        <a href="{{ route('letters.show', $letter) }}" class="font-medium text-brand hover:underline">{{ $letter->title }}</a>
                                        <span class="block truncate text-xs text-muted">{{ $letter->organization?->name }}, {{ $letter->letterType?->name }}</span>
                                    </span>
                                    <span class="flex shrink-0 items-center gap-3">
                                        <x-status-badge :status="$letter->status" />
                                        <span class="hidden text-xs text-muted sm:inline">{{ $letter->created_at?->translatedFormat('d F Y') }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
