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
        <div x-data="{ sidebarOpen: false }" class="min-h-screen">
            {{-- Sidebar desktop --}}
            <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-60 flex-col border-r border-line bg-surface lg:flex">
                <div class="flex h-14 items-center gap-3 border-b border-line px-5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-sm bg-brand text-sm font-semibold text-white">S</span>
                    <div class="min-w-0">
                        <p class="text-base font-semibold leading-tight">SIPS</p>
                        <p class="truncate text-xs leading-tight text-muted">{{ \App\Models\Setting::getValue('school_name', 'SMKN 1 Surabaya') }}</p>
                    </div>
                </div>
                @include('layouts.partials.sidebar-nav')
            </aside>

            {{-- Laci mobile --}}
            <div x-show="sidebarOpen" x-transition.opacity.duration.150ms class="fixed inset-0 z-40 lg:hidden" style="display: none;">
                <button type="button" aria-label="Tutup menu" class="absolute inset-0 bg-ink/50" @click="sidebarOpen = false"></button>
                <aside class="absolute inset-y-0 left-0 flex w-60 flex-col bg-surface shadow-dropdown">
                    <div class="flex h-14 items-center justify-between border-b border-line px-5">
                        <span class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-sm bg-brand text-sm font-semibold text-white">S</span>
                            <span class="text-base font-semibold">SIPS</span>
                        </span>
                        <button type="button" aria-label="Tutup menu" @click="sidebarOpen = false" class="rounded-sm p-2 text-muted hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    @include('layouts.partials.sidebar-nav')
                </aside>
            </div>

            <div class="flex min-h-screen flex-col lg:ml-60">
                {{-- Bar atas --}}
                <header id="app-topbar" class="sticky top-0 z-30 flex min-h-14 items-center justify-between gap-3 border-b border-line bg-surface px-4 sm:px-6">
                    <div class="flex min-w-0 items-center gap-2">
                        <button type="button" aria-label="Buka menu" @click="sidebarOpen = true" class="rounded-sm p-2 text-muted hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand lg:hidden">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                        </button>
                        <div class="min-w-0">
                            @isset($header)
                                {{ $header }}
                            @else
                                <h1 class="text-base font-semibold">SIPS</h1>
                            @endisset
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('notifications.index') }}" aria-label="Notifikasi" class="relative rounded-sm p-2 text-muted hover:bg-canvas hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>
                            @if(auth()->user()->unreadNotifications()->count() > 0)
                                <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-brand"></span>
                            @endif
                        </a>

                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="inline-flex h-10 items-center gap-2 rounded px-2 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                    <span class="hidden max-w-40 truncate sm:inline">{{ Auth::user()->name }}</span>
                                    <span class="hidden rounded-sm bg-brand-tint px-1.5 py-0.5 text-xs font-medium text-brand md:inline">{{ Auth::user()->role->label() }}</span>
                                    <svg class="h-4 w-4 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="border-b border-line px-4 py-3">
                                    <p class="text-sm font-medium text-ink">{{ Auth::user()->name }}</p>
                                    <p class="text-xs text-muted">{{ Auth::user()->email }}</p>
                                </div>
                                <x-dropdown-link :href="route('profile.edit')">Profil</x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Keluar</x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </header>

                <main class="flex-1">
                    {{ $slot }}
                </main>
            </div>

            {{-- Toast notifikasi aksi --}}
        </div>
    </body>
</html>
