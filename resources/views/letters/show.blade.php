<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Surat</h2>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $letter->status->badgeClass() }}">{{ $letter->status->label() }}</span>
            @if($letter->letterType?->requires_principal)
                <span class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800 ring-1 ring-inset ring-purple-300">Perlu ACC Kepala Sekolah</span>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">
            @if(session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="rounded-md bg-red-100 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc ps-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ $letter->title }}</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ $letter->organization?->name }} &middot; {{ $letter->letterType?->name }} &middot; {{ $letter->mode->label() }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if($letter->mode->value === 'form')
                            <a href="{{ route('letters.preview', $letter) }}" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm ring-1 ring-gray-300 hover:bg-gray-50">Pratinjau</a>
                        @endif
                        @if($letter->mode->value === 'form')
                            @can('downloadPdf', $letter)
                                <a href="{{ route('letters.pdf', $letter) }}" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm ring-1 ring-gray-300 hover:bg-gray-50">Unduh PDF</a>
                            @endcan
                        @else
                            @can('downloadFile', $letter)
                                <a href="{{ route('letters.file.download', $letter) }}" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm ring-1 ring-gray-300 hover:bg-gray-50">Unduh File Asli</a>
                            @endcan
                        @endif
                        @can('print', $letter)
                            <form method="POST" action="{{ route('letters.print', $letter) }}" onsubmit="return confirm('Cetak surat ini? PDF akan diunduh dan status dicatat sebagai dicetak.');">
                                @csrf
                                <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ $letter->mode->value === 'upload' ? 'Cetak / Unduh File Asli' : 'Cetak PDF' }}</button>
                            </form>
                        @endcan
                        @can('update', $letter)
                            <a href="{{ route('letters.edit', $letter) }}" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm ring-1 ring-gray-300 hover:bg-gray-50">Ubah</a>
                        @endcan
                        @can('delete', $letter)
                            <form method="POST" action="{{ route('letters.destroy', $letter) }}" onsubmit="return confirm('Hapus surat draft ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-red-700 shadow-sm ring-1 ring-red-300 hover:bg-red-50">Hapus</button>
                            </form>
                        @endcan
                    </div>
                </div>

                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="font-medium text-gray-500">Pembuat</dt><dd class="mt-1 text-gray-900">{{ $letter->creator?->name }}</dd></div>
                    <div><dt class="font-medium text-gray-500">Nomor Surat</dt><dd class="mt-1 text-gray-900">{{ $letter->letter_number ?? '(belum diterbitkan)' }}</dd></div>
                    <div>
                        <dt class="font-medium text-gray-500">Tanggal Kegiatan</dt>
                        <dd class="mt-1 text-gray-900">
                            @if($letter->activity_date_start)
                                {{ $letter->activity_date_start->translatedFormat('d F Y') }}@if($letter->activity_date_end && $letter->activity_date_end->ne($letter->activity_date_start)) s.d. {{ $letter->activity_date_end->translatedFormat('d F Y') }}@endif
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                    <div><dt class="font-medium text-gray-500">Tempat</dt><dd class="mt-1 text-gray-900">{{ $letter->location ?? '-' }}</dd></div>
                    <div><dt class="font-medium text-gray-500">Diajukan pada</dt><dd class="mt-1 text-gray-900">{{ $letter->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd></div>
                    <div>
                        <dt class="font-medium text-gray-500">Disetujui oleh</dt>
                        <dd class="mt-1 text-gray-900">{{ $letter->approver?->name ?? '-' }}@if($letter->approved_at) ({{ $letter->approved_at->format('d-m-Y H:i') }})@endif</dd>
                    </div>
                    <div><dt class="font-medium text-gray-500">Dicetak pada</dt><dd class="mt-1 text-gray-900">{{ $letter->printed_at?->format('d-m-Y H:i') ?? '-' }}</dd></div>
                </dl>

                @php
                    $content = $letter->content ?? [];
                @endphp

                <div class="mt-6 space-y-4 text-sm">
                    @if(!empty($content['description']))
                        <div>
                            <h4 class="font-medium text-gray-900">Deskripsi / Tujuan</h4>
                            <p class="mt-1 whitespace-pre-line text-gray-700">{{ $content['description'] }}</p>
                        </div>
                    @endif
                    @if(!empty($content['participants']))
                        <div><h4 class="font-medium text-gray-900">Peserta</h4><p class="mt-1 text-gray-700">{{ $content['participants'] }}</p></div>
                    @endif
                    @if(!empty($content['amount']))
                        <div><h4 class="font-medium text-gray-900">Jumlah Anggaran</h4><p class="mt-1 text-gray-700">Rp{{ number_format((float) $content['amount'], 0, ',', '.') }}</p></div>
                    @endif
                    @if(!empty($content['students']))
                        <div><h4 class="font-medium text-gray-900">Daftar Siswa</h4><p class="mt-1 whitespace-pre-line text-gray-700">{{ $content['students'] }}</p></div>
                    @endif
                    @if(!empty($content['person_in_charge']))
                        <div><h4 class="font-medium text-gray-900">Penanggung Jawab</h4><p class="mt-1 text-gray-700">{{ $content['person_in_charge'] }}</p></div>
                    @endif
                </div>

                @if($letter->mode->value === 'upload')
                    <div class="mt-6 border-t border-gray-100 pt-4 text-sm">
                        <h4 class="font-medium text-gray-900">File Surat Asli</h4>
                        <p class="mt-1 text-gray-600">{{ basename($letter->file_path ?? '-') }}</p>
                        @can('downloadFile', $letter)
                            <a href="{{ route('letters.file.download', $letter) }}" class="mt-2 inline-block font-medium text-indigo-600 hover:text-indigo-800">Unduh File Asli</a>
                        @endcan
                    </div>
                @endif

                <div class="mt-6 border-t border-gray-100 pt-4 text-sm">
                    <h4 class="font-medium text-gray-900">Lampiran</h4>
                    @if($letter->attachments->isEmpty())
                        <p class="mt-1 text-gray-500">Tidak ada lampiran.</p>
                    @else
                        <ul class="mt-2 divide-y divide-gray-100">
                            @foreach($letter->attachments as $attachment)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-2">
                                    <span class="text-gray-700">
                                        {{ $attachment->original_name }}
                                        <span class="text-xs text-gray-400">({{ number_format($attachment->size / 1024, 1, ',', '.') }} KB)</span>
                                    </span>
                                    <span class="flex items-center gap-3">
                                        @can('downloadFile', $letter)
                                            <a href="{{ route('letters.attachments.download', [$letter, $attachment]) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Unduh</a>
                                        @endcan
                                        @can('update', $letter)
                                            <form method="POST" action="{{ route('letters.attachments.destroy', [$letter, $attachment]) }}" onsubmit="return confirm('Hapus lampiran ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-medium text-red-600 hover:text-red-800">Hapus</button>
                                            </form>
                                        @endcan
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            {{-- Aksi pembuat --}}
            @can('submit', $letter)
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-base font-semibold text-gray-900">{{ $letter->status->value === 'revisi' ? 'Ajukan Ulang' : 'Ajukan Surat' }}</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        @if($letter->organization?->isOsis())
                            Surat OSIS diajukan ke Pembina OSIS terlebih dahulu.
                        @else
                            Surat ekskul diajukan langsung ke Waka Kesiswaan.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('letters.submit', $letter) }}" class="mt-4" onsubmit="return confirm('Ajukan surat ini? Pastikan isi dan pratinjau sudah benar.');">
                        @csrf
                        <x-primary-button>{{ $letter->status->value === 'revisi' ? 'Ajukan Ulang' : 'Ajukan Surat' }}</x-primary-button>
                    </form>
                </div>
            @endcan

            {{-- Peninjauan Pembina OSIS --}}
            @can('reviewPembina', $letter)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                    <h3 class="text-base font-semibold text-gray-900">Peninjauan Pembina OSIS</h3>

                    <form method="POST" action="{{ route('letters.forward', $letter) }}" class="space-y-3">
                        @csrf
                        <div>
                            <x-input-label for="forward_note" value="Catatan (opsional)" />
                            <textarea id="forward_note" name="note" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('note') }}</textarea>
                        </div>
                        <x-primary-button>Teruskan ke Waka</x-primary-button>
                    </form>

                    @include('letters.partials.review-actions', ['letter' => $letter, 'approveRoute' => null])
                </div>
            @endcan

            {{-- Peninjauan Waka --}}
            @can('reviewWaka', $letter)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                    <h3 class="text-base font-semibold text-gray-900">Peninjauan Waka Kesiswaan</h3>
                    @include('letters.partials.review-actions', ['letter' => $letter, 'approveRoute' => route('letters.approve', $letter), 'approveLabel' => $letter->letterType?->requires_principal ? 'ACC & Teruskan ke Kepala Sekolah' : 'ACC / Setujui'])
                </div>
            @endcan

            {{-- Peninjauan Kepala Sekolah --}}
            @can('reviewKepsek', $letter)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                    <h3 class="text-base font-semibold text-gray-900">Peninjauan Kepala Sekolah (ACC Final)</h3>
                    @include('letters.partials.review-actions', ['letter' => $letter, 'approveRoute' => route('letters.approve', $letter), 'approveLabel' => 'ACC / Setujui'])
                </div>
            @endcan

            {{-- Riwayat --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-base font-semibold text-gray-900">Riwayat Persetujuan</h3>

                @if($letter->approvals->isEmpty())
                    <p class="mt-3 text-sm text-gray-600">Belum ada riwayat. Riwayat akan tercatat setiap surat mengajukan / ditinjau.</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr class="text-left text-gray-500">
                                    <th class="py-2 pr-4 font-medium">Waktu</th>
                                    <th class="py-2 pr-4 font-medium">Oleh</th>
                                    <th class="py-2 pr-4 font-medium">Aksi</th>
                                    <th class="py-2 pr-4 font-medium">Perubahan Status</th>
                                    <th class="py-2 font-medium">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($letter->approvals as $approval)
                                    <tr>
                                        <td class="py-2 pr-4 text-gray-600">{{ $approval->created_at?->format('d-m-Y H:i') }}</td>
                                        <td class="py-2 pr-4 text-gray-900">{{ $approval->actor?->name }}</td>
                                        <td class="py-2 pr-4 text-gray-900">{{ $approval->action->label() }}</td>
                                        <td class="py-2 pr-4 text-gray-600">
                                            {{ \App\Enums\LetterStatus::tryFrom($approval->from_status)?->label() ?? $approval->from_status }}
                                            &rarr;
                                            {{ \App\Enums\LetterStatus::tryFrom($approval->to_status)?->label() ?? $approval->to_status }}
                                        </td>
                                        <td class="py-2 text-gray-600">{{ $approval->note ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
