<?php

namespace App\Http\Requests;

use App\Models\LetterType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class LetterTypeFormRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $target = $this->route('letter_type');
        $ignoreId = $target instanceof LetterType ? $target->id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('letter_types', 'code')->ignore($ignoreId),
            ],
            'template_view' => ['nullable', 'string', 'max:255'],
            'form_schema_json' => ['nullable', 'string', 'json'],
            'requires_principal' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $json = $this->input('form_schema_json');

            if ($json === null || $json === '') {
                return;
            }

            $decoded = json_decode((string) $json, true);

            if (! is_array($decoded)) {
                $validator->errors()->add('form_schema_json', 'Skema form harus berupa JSON array/object yang valid.');
            }
        });
    }

    /** @return array<string, mixed>|null */
    public function formSchema(): ?array
    {
        $json = $this->validated('form_schema_json');

        if ($json === null || $json === '') {
            return null;
        }

        $decoded = json_decode((string) $json, true);

        return is_array($decoded) ? $decoded : null;
    }
}
