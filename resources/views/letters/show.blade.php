<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-xl font-semibold leading-tight text-ink">Detail surat</h2>
            <x-status-badge :status="$letter->status" />
            @if($letter->letterType?->requires_principal)
                <span class="hidden h-6 items-center rounded-sm bg-[#E7E4F0] px-2 text-xs font-medium text-[#4B4278] sm:inline-flex">Perlu ACC Kepala Sekolah</span>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto w-full max-w-shell px-4 py-6 sm:px-6">
        @if($errors->any())
            <div class="mb-4 rounded border border-line bg-[#F5DFDC] px-4 py-3 text-sm text-[#8E3029]">
                <ul class="list-disc ps-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Toolbar --}}
        <div class="mb-4 flex flex-wrap justify-end gap-2">
            @if($letter->mode->value === 'form')
                <a href="{{ route('letters.preview', $letter) }}" class="inline-flex h-9 items-center rounded border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Pratinjau</a>
                @can('downloadPdf', $letter)
                    <a href="{{ route('letters.pdf', $letter) }}" class="inline-flex h-9 items-center rounded border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Unduh PDF</a>
                @endcan
            @else
                @can('downloadFile', $letter)
                    <a href="{{ route('letters.file.download', $letter) }}" class="inline-flex h-9 items-center rounded border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Unduh file asli</a>
                @endcan
            @endif
            @can('update', $letter)
                <a href="{{ route('letters.edit', $letter) }}" class="inline-flex h-9 items-center rounded border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Ubah</a>
            @endcan
            @can('delete', $letter)
                <form method="POST" action="{{ route('letters.destroy', $letter) }}" onsubmit="return confirm('Hapus surat draft ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex h-9 items-center rounded border border-[#8E3029] bg-surface px-4 text-sm font-medium text-[#8E3029] hover:bg-[#F5DFDC] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#8E3029] focus-visible:ring-offset-2">Hapus</button>
                </form>
            @endcan
            @can('print', $letter)
                <form method="POST" action="{{ route('letters.print', $letter) }}" onsubmit="return confirm('Cetak surat ini? PDF akan diunduh dan status dicatat sebagai sudah dicetak.');">
                    @csrf
                    <button type="submit" class="inline-flex h-9 items-center rounded bg-brand px-4 text-sm font-medium text-white hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">{{ $letter->mode->value === 'upload' ? 'Cetak / unduh file asli' : 'Cetak PDF' }}</button>
                </form>
            @endcan
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-5">
            {{-- Kiri: kertas surat --}}
            <div class="min-w-0 space-y-6 lg:col-span-3">
                <section class="border border-line bg-surface p-6 sm:p-10" aria-label="Isi surat">
                    @if($letter->mode->value === 'form')
                        <div class="font-letter text-base leading-[1.5] text-ink">
                            @php
                                $template = $letter->letterType?->template_view;
                                $templateView = $template && view()->exists($template) ? $template : 'letters.templates.generic';
                            @endphp
                            @include($templateView, ['letter' => $letter, 'settings' => $settings])
                        </div>
                    @else
                        <div class="font-letter text-base leading-[1.5] text-ink">
                            @include('letters.templates.partials.kop')
                            <div class="mt-8 text-center">
                                <p class="text-lg font-bold uppercase underline">{{ $letter->letterType?->name }}</p>
                                <p class="mt-1 text-xs text-muted">Nomor: {{ $letter->letter_number ?? 'belum diterbitkan' }}</p>
                            </div>
                            <dl class="mt-8 space-y-2">
                                <div><span class="text-muted">Judul kegiatan:</span> {{ $letter->title }}</div>
                                <div><span class="text-muted">Organisasi:</span> {{ $letter->organization?->name }}</div>
                                @if($letter->activity_date_start)
                                    <div><span class="text-muted">Tanggal kegiatan:</span> {{ $letter->activity_date_start->translatedFormat('d F Y') }}@if($letter->activity_date_end && $letter->activity_date_end->ne($letter->activity_date_start)) s.d. {{ $letter->activity_date_end->translatedFormat('d F Y') }}@endif</div>
                                @endif
                                @if($letter->location)
                                    <div><span class="text-muted">Tempat:</span> {{ $letter->location }}</div>
                                @endif
                            </dl>
                            @if(!empty($letter->content['description']))
                                <p class="mt-6 whitespace-pre-line text-justify">{{ $letter->content['description'] }}</p>
                            @endif
                        </div>
                        <div class="mt-8 rounded border border-line bg-canvas p-4 text-sm">
                            <p class="font-medium text-ink">File asli</p>
                            <p class="mt-1 text-muted">{{ basename($letter->file_path ?? '-') }}</p>
                            @can('downloadFile', $letter)
                                <a href="{{ route('letters.file.download', $letter) }}" class="mt-2 inline-block font-medium text-brand hover:underline">Unduh file asli</a>
                            @endcan
                        </div>
                    @endif
                </section>

                {{-- Lampiran --}}
                <section class="rounded border border-line bg-surface p-5 sm:p-6" aria-label="Lampiran">
                    <h3 class="text-base font-semibold text-ink">Lampiran</h3>
                    @if($letter->attachments->isEmpty())
                        <p class="mt-2 text-sm text-muted">Tidak ada lampiran.</p>
                    @else
                        <ul class="mt-2 divide-y divide-line">
                            @foreach($letter->attachments as $attachment)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                                    <span class="text-ink">
                                        {{ $attachment->original_name }}
                                        <span class="text-xs text-muted">({{ number_format($attachment->size / 1024, 1, ',', '.') }} KB)</span>
                                    </span>
                                    <span class="flex items-center gap-4">
                                        @can('downloadFile', $letter)
                                            <a href="{{ route('letters.attachments.download', [$letter, $attachment]) }}" class="font-medium text-brand hover:underline">Unduh</a>
                                        @endcan
                                        @can('update', $letter)
                                            <form method="POST" action="{{ route('letters.attachments.destroy', [$letter, $attachment]) }}" onsubmit="return confirm('Hapus lampiran ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-medium text-[#8E3029] hover:underline">Hapus</button>
                                            </form>
                                        @endcan
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            {{-- Kanan: lembar persetujuan & aksi --}}
            <div class="min-w-0 space-y-4 lg:col-span-2 lg:sticky lg:top-20">
                <section class="rounded border border-line bg-surface p-5 sm:p-6" aria-label="Lembar persetujuan">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="text-base font-semibold text-ink">Lembar persetujuan</h3>
                        @if(in_array($letter->status->value, ['disetujui', 'dicetak'], true))
                            <span class="inline-block rotate-[3deg] rounded-sm border-2 border-[#1F5A3B] px-2 py-1 text-center leading-tight text-[#1F5A3B]">
                                <span class="block text-sm font-bold uppercase">Disetujui</span>
                                <span class="block text-[10px] font-medium normal-case">{{ $letter->approved_at?->translatedFormat('d F Y') }}</span>
                            </span>
                        @endif
                    </div>

                    <ol class="ml-2 mt-5 border-l border-line">
                        @foreach($approvalSteps as $step)
                            <li class="relative pb-5 pl-6 last:pb-0">
                                <span class="absolute -left-[7px] top-1 h-3.5 w-3.5 rounded-full border-2 {{ $step['state'] === 'done' ? 'border-brand bg-brand' : ($step['state'] === 'current' ? 'border-brand bg-surface' : 'border-line bg-surface') }}"></span>
                                <p class="text-sm font-medium text-ink">{{ $step['label'] }}</p>
                                @if($step['actorName'])
                                    <p class="mt-0.5 text-sm text-muted">{{ $step['actorName'] }}, {{ $step['actionLabel'] }}</p>
                                    <p class="text-xs text-muted">{{ $step['at']?->translatedFormat('d F Y H:i') }}</p>
                                    @if($step['note'])
                                        <p class="mt-1 text-sm text-ink">Catatan: {{ $step['note'] }}</p>
                                    @endif
                                @elseif($step['state'] === 'current')
                                    <p class="mt-0.5 text-sm text-muted">Sedang menunggu tindakan.</p>
                                @else
                                    <p class="mt-0.5 text-sm text-muted">Belum ada tindakan.</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>

                    <dl class="mt-5 space-y-2 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-muted">Nomor surat</dt><dd class="font-medium text-ink">{{ $letter->letter_number ?? 'Belum diterbitkan' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">Pengaju</dt><dd class="text-ink">{{ $letter->creator?->name }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">Diajukan</dt><dd class="text-ink">{{ $letter->submitted_at?->translatedFormat('d F Y H:i') ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">Disetujui oleh</dt><dd class="text-ink">{{ $letter->approver?->name ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">Dicetak</dt><dd class="text-ink">{{ $letter->printed_at?->translatedFormat('d F Y H:i') ?? '-' }}</dd></div>
                    </dl>
                </section>

                @can('submit', $letter)
                    <section class="rounded border border-line bg-surface p-5 sm:p-6">
                        <h3 class="text-base font-semibold text-ink">{{ $letter->status->value === 'revisi' ? 'Ajukan ulang' : 'Ajukan surat' }}</h3>
                        <p class="mt-1 text-sm text-muted">
                            @if($letter->organization?->isOsis())
                                Surat OSIS diajukan ke Pembina OSIS terlebih dahulu.
                            @else
                                Surat ekskul diajukan langsung ke Waka Kesiswaan.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('letters.submit', $letter) }}" class="mt-4" onsubmit="return confirm('Ajukan surat ini? Pastikan isi surat sudah benar.');">
                            @csrf
                            <x-primary-button>{{ $letter->status->value === 'revisi' ? 'Ajukan ulang' : 'Ajukan surat' }}</x-primary-button>
                        </form>
                    </section>
                @endcan

                @can('reviewPembina', $letter)
                    <section class="space-y-5 rounded border border-line bg-surface p-5 sm:p-6">
                        <h3 class="text-base font-semibold text-ink">Pembina OSIS</h3>
                        <form method="POST" action="{{ route('letters.forward', $letter) }}" class="space-y-3">
                            @csrf
                            <div>
                                <x-input-label for="forward_note" value="Catatan (opsional)" />
                                <textarea id="forward_note" name="note" rows="2" class="mt-1 block w-full rounded border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">{{ old('note') }}</textarea>
                            </div>
                            <x-primary-button>Teruskan ke Waka</x-primary-button>
                        </form>
                        @include('letters.partials.review-actions', ['letter' => $letter, 'approveRoute' => null])
                    </section>
                @endcan

                @can('reviewWaka', $letter)
                    <section class="space-y-5 rounded border border-line bg-surface p-5 sm:p-6">
                        <h3 class="text-base font-semibold text-ink">Waka Kesiswaan</h3>
                        @include('letters.partials.review-actions', ['letter' => $letter, 'approveRoute' => route('letters.approve', $letter), 'approveLabel' => $letter->letterType?->requires_principal ? 'Setujui dan teruskan ke Kepala Sekolah' : 'Setujui'])
                    </section>
                @endcan

                @can('reviewKepsek', $letter)
                    <section class="space-y-5 rounded border border-line bg-surface p-5 sm:p-6">
                        <h3 class="text-base font-semibold text-ink">Kepala Sekolah</h3>
                        @include('letters.partials.review-actions', ['letter' => $letter, 'approveRoute' => route('letters.approve', $letter), 'approveLabel' => 'Setujui'])
                    </section>
                @endcan
            </div>
        </div>

        {{-- Riwayat lengkap --}}
        <section class="mt-6 rounded border border-line bg-surface p-5 sm:p-6" aria-label="Riwayat persetujuan">
            <h3 class="text-base font-semibold text-ink">Riwayat persetujuan</h3>
            @if($letter->approvals->isEmpty())
                <p class="mt-3 text-sm text-muted">Belum ada riwayat. Riwayat akan tercatat setiap surat diajukan atau ditinjau.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="data-table min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-line text-left text-[13px] text-muted">
                                <th class="py-2 pr-4 font-medium">Waktu</th>
                                <th class="py-2 pr-4 font-medium">Oleh</th>
                                <th class="py-2 pr-4 font-medium">Aksi</th>
                                <th class="py-2 pr-4 font-medium">Perubahan status</th>
                                <th class="py-2 font-medium">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($letter->approvals as $approval)
                                <tr class="hover:bg-[#F7F8F6]">
                                    <td class="py-3 pr-4 text-muted">{{ $approval->created_at?->translatedFormat('d F Y H:i') }}</td>
                                    <td class="py-3 pr-4 font-medium text-ink">{{ $approval->actor?->name }}</td>
                                    <td class="py-3 pr-4 text-ink">{{ $approval->action->label() }}</td>
                                    <td class="py-3 pr-4 text-muted">
                                        {{ \App\Enums\LetterStatus::tryFrom($approval->from_status)?->label() ?? $approval->from_status }}
                                        menjadi
                                        {{ \App\Enums\LetterStatus::tryFrom($approval->to_status)?->label() ?? $approval->to_status }}
                                    </td>
                                    <td class="py-3 text-muted">{{ $approval->note ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
