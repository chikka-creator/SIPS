<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-ink leading-tight">Pengguna</h2>
            @can('create', \App\Models\User::class)
                <a href="{{ route('users.create') }}" class="rounded bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-brand-hover">Tambah Pengguna</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-shell mx-auto sm:px-6 lg:px-8 px-4 sm:px-0 space-y-6">

            <form method="GET" action="{{ route('users.index') }}" class="bg-white border border-line sm:rounded p-4 flex flex-wrap items-end gap-3">
                <div>
                    <x-input-label for="role" value="Role" />
                    <select id="role" name="role" class="mt-1 block h-10 rounded border border-line bg-surface px-2 text-sm text-ink focus:border-brand focus:ring-brand focus:outline-none">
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

            <div class="bg-white overflow-hidden sm:rounded">
                <div class="p-6">
                    @if($users->isEmpty())
                        <p class="text-sm text-muted">Belum ada pengguna yang cocok.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="data-table min-w-full divide-y divide-line text-sm">
                                <thead>
                                    <tr class="text-left text-muted">
                                        <th class="py-2 pr-4 font-medium">Nama</th>
                                        <th class="py-2 pr-4 font-medium">Email / Username</th>
                                        <th class="py-2 pr-4 font-medium">Role</th>
                                        <th class="py-2 pr-4 font-medium">Organisasi</th>
                                        <th class="py-2 pr-4 font-medium">Status</th>
                                        <th class="py-2 font-medium"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($users as $account)
                                        <tr>
                                            <td class="py-2 pr-4 font-medium text-ink">{{ $account->name }}</td>
                                            <td class="py-2 pr-4 text-muted">{{ $account->email }}<span class="block text-xs text-muted">{{ $account->username }}</span></td>
                                            <td class="py-2 pr-4"><span class="inline-flex rounded-sm bg-brand-tint px-2.5 py-0.5 text-xs font-medium text-brand ring-1 ring-inset ring-line">{{ $account->role->label() }}</span></td>
                                            <td class="py-2 pr-4 text-muted">
                                                @forelse($account->organizations as $organization)
                                                    {{ $organization->name }}@unless($loop->last), @endunless
                                                @empty
                                                    <span class="text-muted">-</span>
                                                @endforelse
                                            </td>
                                            <td class="py-2 pr-4">
                                                @if($account->is_active)
                                                    <span class="inline-flex rounded-sm bg-[#DDEEE3] px-2 text-xs font-medium text-[#1F5A3B]">Aktif</span>
                                                @else
                                                    <span class="inline-flex rounded-sm bg-[#ECEEEC] px-2 text-xs font-medium text-[#4A5458]">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td class="py-2">
                                                @can('update', $account)
                                                    <a href="{{ route('users.edit', $account) }}" class="font-medium text-brand hover:text-brand-hover">Ubah</a>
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
