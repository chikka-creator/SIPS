<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $role = UserRole::tryFrom((string) $request->query('role', ''));

        $users = User::query()
            ->with(['organizations'])
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->query('q').'%';
                $query->where(fn ($sub) => $sub
                    ->where('name', 'like', $q)
                    ->orWhere('email', 'like', $q)
                    ->orWhere('username', 'like', $q));
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'selectedRole' => $role?->value,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'user' => new User(['is_active' => true, 'role' => UserRole::Osis]),
            'roles' => UserRole::cases(),
            'organizations' => $this->activeOrganizations(),
            'selectedOrganizationIds' => [],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($request, $validated) {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'password' => $validated['password'],
                'role' => $validated['role'],
                'nip' => $validated['nip'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $this->syncOrganizations($user, $request);

            return $user;
        });

        return redirect()->route('users.index')
            ->with('status', "Akun '{$user->name}' berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $user->loadMissing('organizations');

        return view('users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
            'organizations' => $this->activeOrganizations(),
            'selectedOrganizationIds' => $user->organizations->pluck('id')->all(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated, $user) {
            $attributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'role' => $validated['role'],
                'nip' => $validated['nip'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ];

            if (! empty($validated['password'])) {
                $attributes['password'] = $validated['password'];
            }

            $user->update($attributes);

            $this->syncOrganizations($user, $request);
        });

        return redirect()->route('users.index')
            ->with('status', "Akun '{$user->name}' berhasil diperbarui.");
    }

    private function syncOrganizations(User $user, StoreUserRequest|UpdateUserRequest $request): void
    {
        $ids = $request->organizationIds();
        $position = $request->organizationPosition();

        $user->organizations()->sync(
            collect($ids)->mapWithKeys(fn (int $id) => [$id => ['position' => $position->value]])->all()
        );
    }

    /** @return Collection<int, Organization> */
    private function activeOrganizations(): Collection
    {
        return Organization::query()
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get();
    }
}
