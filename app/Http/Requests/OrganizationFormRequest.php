<?php

namespace App\Http\Requests;

use App\Enums\OrganizationType;
use App\Enums\UserRole;
use App\Models\Organization;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class OrganizationFormRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
            ]);
        }
    }

    /**
     * Waka hanya boleh membuat/mengubah ekskul; admin boleh semua tipe.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $isWaka = $user?->hasRole(UserRole::WakaKesiswaan) ?? false;

        $organization = $this->route('organization');
        $ignoreId = $organization instanceof Organization ? $organization->id : null;

        $submittedType = $this->input('type', $organization instanceof Organization ? $organization->type?->value : null);
        $pembinaRole = $submittedType === OrganizationType::Osis->value
            ? UserRole::PembinaOsis->value
            : UserRole::PembinaEkskul->value;

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => [
                'required',
                $isWaka
                    ? Rule::in([OrganizationType::Ekskul->value])
                    : Rule::in(OrganizationType::values()),
            ],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('organizations', 'code')->ignore($ignoreId),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'pembina_user_ids' => ['nullable', 'array'],
            'pembina_user_ids.*' => [
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', $pembinaRole)
                    ->where('is_active', true),
            ],
        ];
    }

    /** @return list<int> */
    public function pembinaUserIds(): array
    {
        return array_map('intval', (array) $this->validated('pembina_user_ids') ?? []);
    }
}
