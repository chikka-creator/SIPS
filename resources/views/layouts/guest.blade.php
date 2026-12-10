<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SIPS') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-ink antialiased">
        <div class="grid min-h-screen lg:grid-cols-2">
            {{-- Kolom form --}}
            <section class="flex items-center justify-center bg-surface px-6 py-10">
                <div class="w-full max-w-sm">
                    <div class="mb-8 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-sm bg-brand text-base font-semibold text-white">S</span>
                        <div>
                            <p class="text-lg font-semibold leading-tight">SIPS</p>
                            <p class="text-xs leading-tight text-muted">Sistem Perizinan Surat</p>
                        </div>
                    </div>
                    {{ $slot }}
                </div>
            </section>

            {{-- Panel dokumen (layar lebar saja) --}}
            <aside class="relative hidden items-center justify-center overflow-hidden bg-[#E6EAE6] p-10 lg:flex" aria-hidden="true">
                <div class="relative w-full max-w-md border border-line bg-surface p-10">
                    <div class="border-b-2 border-double border-brand pb-4 text-center">
                        <p class="font-letter text-lg font-bold uppercase">{{ \App\Models\Setting::getValue('school_name', 'SMKN 1 Surabaya') }}</p>
                        <p class="mt-1 font-letter text-xs text-muted">{{ \App\Models\Setting::getValue('school_address', '') }}</p>
                    </div>

                    <p class="mt-6 text-center font-letter text-base font-bold underline">SURAT IZIN KEGIATAN</p>
                    <p class="mt-1 text-center font-letter text-xs text-muted">Nomor: 014/IZN/OSIS/XII/2026</p>

                    <div class="mt-5 space-y-3 font-letter text-sm leading-relaxed text-ink">
                        <p>Sehubungan dengan kegiatan Pensi Akhir Tahun yang akan dilaksanakan oleh OSIS, bersama ini kami mengajukan permohonan izin kegiatan sebagaimana diuraikan berikut.</p>
                        <p>Judul Kegiatan : Pensi Akhir Tahun<br>Tanggal Kegiatan : 19 Desember 2026<br>Tempat : Lapangan Sekolah</p>
                        <p>Demikian surat izin kegiatan ini dibuat. Atas perhatian dan izin yang diberikan, kami ucapkan terima kasih.</p>
                    </div>

                    <div class="relative mt-10 font-letter text-sm">
                        <p>Waka Kesiswaan,</p>
                        <div class="h-14"></div>
                        <p class="font-bold underline">{{ \App\Models\Setting::getValue('waka_name') ?: 'Waka Kesiswaan' }}</p>
                        <span class="absolute bottom-2 right-2 inline-block rotate-[3deg] rounded-sm border-2 border-[#1F5A3B] px-3 py-1 text-sm font-bold uppercase text-[#1F5A3B]">Disetujui</span>
                    </div>
                </div>
            </aside>
        </div>
    </body>
</html>
