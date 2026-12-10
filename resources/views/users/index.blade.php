<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Pengguna</h2>
            @can('create', \App\Models\User::class)
                <a href="{{ route('users.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Tambah Pengguna</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">
            @if(session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <form method="GET" action="{{ route('users.index') }}" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div>
                    <x-input-label for="role" value="Role" />
                    <select id="role" name="role" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Semua role</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->value }}" @selected($selectedRole === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1 min-w-[200px]">
                    <x-input-label for="q" value="Cari nama/email/username" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full" :value="request('q')" />
                </div>
                <x-primary-button>Filter</x-primary-button>
            </form>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if($users->isEmpty())
                        <p class="text-sm text-gray-600">Belum ada pengguna yang cocok.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left text-gray-500">
                                        <th class="py-2 pr-4 font-medium">Nama</th>
                                        <th class="py-2 pr-4 font-medium">Email / Username</th>
                                        <th class="py-2 pr-4 font-medium">Role</th>
                                        <th class="py-2 pr-4 font-medium">Organisasi</th>
                                        <th class="py-2 pr-4 font-medium">Status</th>
                                        <th class="py-2 font-medium"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($users as $account)
                                        <tr>
                                            <td class="py-2 pr-4 font-medium text-gray-900">{{ $account->name }}</td>
                                            <td class="py-2 pr-4 text-gray-600">{{ $account->email }}<span class="block text-xs text-gray-400">{{ $account->username }}</span></td>
                                            <td class="py-2 pr-4"><span class="inline-flex rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 ring-1 ring-inset ring-indigo-300">{{ $account->role->label() }}</span></td>
                                            <td class="py-2 pr-4 text-gray-600">
                                                @forelse($account->organizations as $organization)
                                                    {{ $organization->name }}@unless($loop->last), @endunless
                                                @empty
                                                    <span class="text-gray-400">-</span>
                                                @endforelse
                                            </td>
                                            <td class="py-2 pr-4">
                                                @if($account->is_active)
                                                    <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 ring-1 ring-inset ring-green-300">Aktif</span>
                                                @else
                                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-300">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td class="py-2">
                                                @can('update', $account)
                                                    <a href="{{ route('users.edit', $account) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Ubah</a>
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">{{ $users->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
