<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-ink">Notifikasi</h2>
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button type="submit" class="inline-flex h-9 items-center rounded border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">Tandai semua sudah dibaca</button>
            </form>
        </div>
    </x-slot>

    <div class="mx-auto w-full max-w-shell px-4 py-6 sm:px-6">
        <section class="rounded border border-line bg-surface p-5 sm:p-6" aria-label="Daftar notifikasi">
            @if($notifications->isEmpty())
                <p class="text-sm text-muted">Belum ada notifikasi.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach($notifications as $notification)
                        <li class="flex items-start justify-between gap-4 py-4">
                            <div class="flex min-w-0 items-start gap-3">
                                @if($notification->read_at)
                                    <span class="mt-2 h-2 w-2 shrink-0" aria-hidden="true"></span>
                                @else
                                    <span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-brand" aria-label="Belum dibaca"></span>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-sm {{ $notification->read_at ? 'text-muted' : 'font-medium text-ink' }}">{{ $notification->data['message'] ?? 'Notifikasi surat' }}</p>
                                    <p class="mt-1 text-xs text-muted">{{ $notification->created_at?->translatedFormat('d F Y H:i') }}</p>
                                </div>
                            </div>
                            @if(!($accessibleLetterIds ?? collect())->contains($notification->data['letter_id'] ?? null))
                                <span class="shrink-0 text-xs text-muted">Surat ini sudah dihapus atau Anda tidak punya akses.</span>
                            @elseif($notification->read_at)
                                <span class="shrink-0 text-xs text-muted">Sudah dibaca</span>
                            @else
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="shrink-0">
                                    @csrf
                                    <button type="submit" class="text-sm font-medium text-brand hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand rounded-sm">Buka surat</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $notifications->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
