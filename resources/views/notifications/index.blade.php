<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Notifikasi</h2>
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button type="submit" class="rounded-md bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm ring-1 ring-gray-300 hover:bg-gray-50">Tandai Semua Dibaca</button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">
            @if(session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if($notifications->isEmpty())
                        <p class="text-sm text-gray-600">Belum ada notifikasi.</p>
                    @else
                        <ul class="divide-y divide-gray-100">
                            @foreach($notifications as $notification)
                                <li class="py-4 flex items-start justify-between gap-4 {{ $notification->read_at ? '' : 'bg-indigo-50 -mx-3 px-3 rounded' }}">
                                    <div>
                                        <p class="text-sm {{ $notification->read_at ? 'text-gray-700' : 'font-medium text-gray-900' }}">{{ $notification->data['message'] ?? 'Notifikasi surat' }}</p>
                                        <p class="mt-1 text-xs text-gray-500">{{ $notification->created_at?->translatedFormat('d F Y H:i') }}</p>
                                    </div>
                                    @if($notification->read_at)
                                        <span class="text-xs text-gray-400">Dibaca</span>
                                    @else
                                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                            @csrf
                                            <button type="submit" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Tandai dibaca &amp; buka</button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-4">{{ $notifications->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
