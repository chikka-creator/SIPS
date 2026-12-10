<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class LetterFormRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organization_id' => [
                'required',
                'integer',
                Rule::exists('organizations', 'id')->where('is_active', true),
            ],
            'letter_type_id' => [
                'required',
                'integer',
                Rule::exists('letter_types', 'id')->where('is_active', true),
            ],
            'title' => ['required', 'string', 'max:255'],
            'activity_date_start' => ['nullable', 'date'],
            'activity_date_end' => ['nullable', 'date', 'after_or_equal:activity_date_start'],
            'location' => ['nullable', 'string', 'max:255'],
            'content.description' => ['required', 'string'],
            'content.person_in_charge' => ['required', 'string', 'max:255'],
            'content.participants' => ['nullable', 'string'],
            'content.amount' => ['nullable', 'numeric', 'min:0'],
            'content.students' => ['nullable', 'string'],
        ];
    }

    /**
     * Isi form yang disimpan terstruktur ke letters.content (JSON),
     * hanya field yang terisi.
     *
     * @return array<string, mixed>
     */
    public function letterContent(): array
    {
        $content = collect((array) $this->validated('content') ?? [])
            ->reject(fn ($value) => $value === null || $value === '')
            ->all();

        if (isset($content['amount'])) {
            $content['amount'] = $content['amount'] + 0;
        }

        return $content;
    }
}
