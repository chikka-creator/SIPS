<?php

namespace App\Http\Requests;

use App\Enums\OrganizationPosition;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

abstract class UserFormRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
        }

        if ($this->filled('username')) {
            $this->merge(['username' => trim((string) $this->input('username'))]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $target = $this->route('user');
        $ignoreId = $target instanceof User ? $target->id : null;
        $isUpdate = $ignoreId !== null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($ignoreId),
            ],
            'username' => [
                'required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($ignoreId),
            ],
            'password' => [
                $isUpdate ? 'nullable' : 'required',
                'confirmed',
                Password::defaults(),
            ],
            'role' => ['required', Rule::in(UserRole::values())],
            'nip' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'organization_ids' => ['nullable', 'array'],
            'organization_ids.*' => [
                'integer',
                Rule::exists('organizations', 'id')->where('is_active', true),
            ],
            'organization_position' => [
                'nullable',
                Rule::in(OrganizationPosition::values()),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $target = $this->route('user');

            if (! $target instanceof User) {
                return;
            }

            $isSelf = $target->id === $this->user()?->id;
            $demotesAdmin = $target->hasRole(UserRole::Admin)
                && $this->input('role') !== UserRole::Admin->value;
            $deactivates = $target->isActive() && ! $this->boolean('is_active', true);

            if ($isSelf && ($demotesAdmin || $deactivates)) {
                $validator->errors()->add('role', 'Anda tidak dapat mengubah role atau menonaktifkan akun Anda sendiri.');

                return;
            }

            if ($target->hasRole(UserRole::Admin) && ($demotesAdmin || $deactivates)) {
                $otherActiveAdmins = User::query()
                    ->where('role', UserRole::Admin->value)
                    ->where('is_active', true)
                    ->whereKeyNot($target->id)
                    ->count();

                if ($otherActiveAdmins === 0) {
                    $validator->errors()->add('role', 'Sistem harus memiliki minimal satu admin aktif.');
                }
            }
        });
    }

    /** @return list<int> */
    public function organizationIds(): array
    {
        return array_map('intval', (array) $this->validated('organization_ids') ?? []);
    }

    public function organizationPosition(): OrganizationPosition
    {
        $position = $this->validated('organization_position');

        if ($position) {
            return OrganizationPosition::from($position);
        }

        return match (UserRole::from($this->validated('role'))) {
            UserRole::PembinaOsis, UserRole::PembinaEkskul => OrganizationPosition::Pembina,
            default => OrganizationPosition::Pengurus,
        };
    }
}
