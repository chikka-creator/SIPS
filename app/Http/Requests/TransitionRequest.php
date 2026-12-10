<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi aksi diperiksa LetterWorkflowService lewat Policy.
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $routeName = $this->route()?->getName() ?? '';
        $noteRequired = str_contains($routeName, 'revise') || str_contains($routeName, 'reject');

        return [
            'note' => [$noteRequired ? 'required' : 'nullable', 'string', 'max:2000'],
        ];
    }
}
