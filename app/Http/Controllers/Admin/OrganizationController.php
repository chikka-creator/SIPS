<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrganizationPosition;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Organization::class);

        $organizations = Organization::query()
            ->with(['pembina'])
            ->withCount('letters')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('organizations.index', [
            'organizations' => $organizations,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Organization::class);

        return view('organizations.create', [
            'organization' => new Organization(['is_active' => true]),
            'pembinaCandidates' => $this->pembinaCandidates(),
            'selectedPembinaIds' => [],
        ]);
    }

    public function store(StoreOrganizationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $organization = DB::transaction(function () use ($request, $validated) {
            $organization = Organization::query()->create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'code' => $validated['code'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $this->syncPembina($organization, $request->pembinaUserIds());

            return $organization;
        });

        return redirect()->route('organizations.index')
            ->with('status', "Organisasi '{$organization->name}' berhasil ditambahkan.");
    }

    public function edit(Organization $organization): View
    {
        $this->authorize('update', $organization);

        $organization->loadMissing('pembina');

        return view('organizations.edit', [
            'organization' => $organization,
            'pembinaCandidates' => $this->pembinaCandidates(),
            'selectedPembinaIds' => $organization->pembina->pluck('id')->all(),
        ]);
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated, $organization) {
            $organization->update([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'code' => $validated['code'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $this->syncPembina($organization, $request->pembinaUserIds());
        });

        return redirect()->route('organizations.index')
            ->with('status', "Organisasi '{$organization->name}' berhasil diperbarui.");
    }

    /**
     * Selaraskan pivot organization_user berposisi pembina:
     * lepas pembina lama yang tidak dipilih, pasang yang baru terpilih.
     * Pivot berposisi pengurus (mis. anggota OSIS) tidak disentuh.
     *
     * @param  list<int>  $userIds
     */
    private function syncPembina(Organization $organization, array $userIds): void
    {
        $currentPembinaIds = $organization->pembina()->pluck('users.id')->all();

        $toDetach = array_diff($currentPembinaIds, $userIds);

        if ($toDetach !== []) {
            $organization->users()->detach(array_values($toDetach));
        }

        foreach ($userIds as $userId) {
            if (in_array($userId, $currentPembinaIds, true)) {
                continue;
            }

            if ($organization->users()->whereKey($userId)->exists()) {
                $organization->users()->updateExistingPivot($userId, [
                    'position' => OrganizationPosition::Pembina->value,
                ]);
            } else {
                $organization->users()->attach($userId, [
                    'position' => OrganizationPosition::Pembina->value,
                ]);
            }
        }
    }

    /** @return Collection<int, User> */
    private function pembinaCandidates(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::PembinaEkskul->value, UserRole::PembinaOsis->value])
            ->orderBy('role')
            ->orderBy('name')
            ->get();
    }
}
