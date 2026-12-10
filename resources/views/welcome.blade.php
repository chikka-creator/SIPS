@php
    $schoolName = \App\Models\Setting::getValue('school_name', config('app.name'));
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>SIPS &mdash; {{ $schoolName }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas font-sans text-ink antialiased">
        <div class="min-h-screen flex flex-col">
            <header class="border-b border-line bg-surface">
                <div class="mx-auto max-w-shell px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded bg-brand text-sm font-bold text-white">S</span>
                            <div>
                                <p class="text-sm font-semibold text-ink">SIPS</p>
                                <p class="text-xs text-muted">Sistem Perizinan Surat</p>
                            </div>
                        </div>
                        <nav class="flex items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex h-9 items-center rounded bg-brand px-4 text-sm font-medium text-white hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Dashboard</a>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex h-9 items-center rounded bg-brand px-4 text-sm font-medium text-white hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Masuk</a>
                            @endauth
                        </nav>
                    </div>
                </div>
            </header>

            <main class="flex-1">
                <div class="mx-auto max-w-shell px-4 py-16 sm:px-6 lg:px-8">
                    <div class="max-w-3xl">
                        <h1 class="text-3xl font-semibold leading-tight text-ink sm:text-4xl">
                            Pengajuan dan persetujuan surat kegiatan {{ $schoolName }}
                        </h1>
                        <p class="mt-4 max-w-prose text-base text-muted">
                            OSIS dan ekstrakurikuler mengajukan surat melalui website. Surat melewati jalur
                            persetujuan sesuai asalnya, dan Waka Kesiswaan mencetak surat yang disetujui.
                            Setiap surat tercatat dan dapat dilacak statusnya.
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex h-10 items-center rounded bg-brand px-5 text-sm font-medium text-white hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Buka dashboard</a>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex h-10 items-center rounded bg-brand px-5 text-sm font-medium text-white hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Masuk ke SIPS</a>
                            @endauth
                        </div>
                        <p class="mt-6 text-sm text-muted">
                            Sistem internal sekolah. Akun dibuat oleh admin sekolah &mdash; tidak tersedia pendaftaran mandiri.
                        </p>
                    </div>
                </div>
            </main>

            <footer class="border-t border-line bg-surface">
                <div class="mx-auto max-w-shell px-4 py-6 text-sm text-muted sm:px-6 lg:px-8">
                    SIPS &mdash; {{ $schoolName }}
                </div>
            </footer>
        </div>
    </body>
</html>
