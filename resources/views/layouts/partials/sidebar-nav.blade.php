@php
    $user = auth()->user();
    $unreadCount = $user->unreadNotifications()->count();

    $queueStatus = match (true) {
        $user->hasRole(\App\Enums\UserRole::PembinaOsis) => 'diajukan_ke_pembina',
        $user->hasRole(\App\Enums\UserRole::WakaKesiswaan) => 'diajukan_ke_waka',
        $user->hasRole(\App\Enums\UserRole::KepalaSekolah) => 'diajukan_ke_kepsek',
        default => null,
    };

    $linkClass = fn (bool $active) => 'flex items-center justify-between h-10 px-3 rounded text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-brand '.($active
        ? 'bg-brand-tint text-brand font-medium'
        : 'text-muted hover:text-ink hover:bg-canvas');
@endphp

<nav class="flex-1 overflow-y-auto px-3 py-4">
    <div class="space-y-1">
        <a href="{{ route('dashboard') }}" class="{{ $linkClass(request()->routeIs('dashboard')) }}">
            <span>Dashboard</span>
        </a>
        <a href="{{ route('letters.index') }}" class="{{ $linkClass(request()->routeIs('letters.index') && !request()->filled('status')) }}">
            <span>Surat</span>
        </a>
        @if($queueStatus)
            <a href="{{ route('letters.index', ['status' => $queueStatus]) }}" class="{{ $linkClass(request()->routeIs('letters.index') && request()->query('status') === $queueStatus) }}">
                <span>Antrean</span>
            </a>
        @endif
        <a href="{{ route('notifications.index') }}" class="{{ $linkClass(request()->routeIs('notifications.*')) }}">
            <span>Notifikasi</span>
            @if($unreadCount > 0)
                <span class="inline-flex items-center justify-center min-w-5 h-5 px-1 rounded-sm bg-brand text-white text-xs font-medium">{{ $unreadCount }}</span>
            @endif
        </a>
    </div>

    @if($user->can('viewAny', \App\Models\Organization::class) || $user->can('viewAny', \App\Models\User::class) || $user->can('viewAny', \App\Models\LetterType::class) || $user->can('update', \App\Models\Setting::class))
        <div class="mt-6 border-t border-line pt-4">
            <p class="px-3 pb-2 text-xs font-medium text-muted">Pengelolaan</p>
            <div class="space-y-1">
                @if($user->can('viewAny', \App\Models\Organization::class))
                    <a href="{{ route('organizations.index') }}" class="{{ $linkClass(request()->routeIs('organizations.*')) }}"><span>Organisasi</span></a>
                @endif
                @if($user->can('viewAny', \App\Models\User::class))
                    <a href="{{ route('users.index') }}" class="{{ $linkClass(request()->routeIs('users.*')) }}"><span>Pengguna</span></a>
                @endif
                @if($user->can('viewAny', \App\Models\LetterType::class))
                    <a href="{{ route('letter-types.index') }}" class="{{ $linkClass(request()->routeIs('letter-types.*')) }}"><span>Jenis Surat</span></a>
                @endif
                @if($user->can('update', \App\Models\Setting::class))
                    <a href="{{ route('settings.edit') }}" class="{{ $linkClass(request()->routeIs('settings.*')) }}"><span>Pengaturan</span></a>
                @endif
            </div>
        </div>
    @endif
</nav>

<div class="border-t border-line px-5 py-4">
    <p class="truncate text-sm font-medium text-ink">{{ $user->name }}</p>
    <p class="truncate text-xs text-muted">{{ $user->role->label() }}</p>
    <div class="mt-3 flex gap-4 text-sm">
        <a href="{{ route('profile.edit') }}" class="text-brand hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand rounded-sm">Profil</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-brand hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand rounded-sm">Keluar</button>
        </form>
    </div>
</div>
