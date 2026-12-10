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
    <body class="bg-gray-100 font-sans antialiased">
        <div class="min-h-screen flex flex-col">
            <header class="bg-white shadow-sm">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-md bg-indigo-600 text-sm font-bold text-white">S</span>
                            <div>
                                <p class="text-sm font-semibold text-gray-900">SIPS</p>
                                <p class="text-xs text-gray-500">Sistem Perizinan Surat</p>
                            </div>
                        </div>
                        <nav class="flex items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Dashboard</a>
                            @else
                                <a href="{{ route('login') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Masuk</a>
                            @endauth
                        </nav>
                    </div>
                </div>
            </header>

            <main class="flex-1">
                <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                    <div class="max-w-3xl">
                        <h1 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">
                            Pengajuan dan persetujuan surat kegiatan {{ $schoolName }}
                        </h1>
                        <p class="mt-4 text-base text-gray-600">
                            OSIS dan ekstrakurikuler mengajukan surat melalui website, surat melewati jalur
                            persetujuan sesuai asalnya, dan Waka Kesiswaan memberi ACC final lalu mencetak
                            surat yang disetujui. Setiap surat tercatat dan dapat dilacak statusnya.
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="rounded-md bg-indigo-600 px-5 py-3 text-sm font-medium text-white hover:bg-indigo-700">Buka Dashboard</a>
                            @else
                                <a href="{{ route('login') }}" class="rounded-md bg-indigo-600 px-5 py-3 text-sm font-medium text-white hover:bg-indigo-700">Masuk ke SIPS</a>
                            @endauth
                        </div>
                        <p class="mt-6 text-sm text-gray-500">
                            Sistem internal sekolah. Akun dibuat oleh admin sekolah &mdash; tidak tersedia pendaftaran mandiri.
                        </p>
                    </div>
                </div>
            </main>

            <footer class="bg-white">
                <div class="mx-auto max-w-7xl px-4 py-6 text-sm text-gray-500 sm:px-6 lg:px-8">
                    SIPS &mdash; {{ $schoolName }}
                </div>
            </footer>
        </div>
    </body>
</html>
