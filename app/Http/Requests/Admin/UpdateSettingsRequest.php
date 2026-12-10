<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Setting::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'school_name' => ['required', 'string', 'max:255'],
            'school_address' => ['nullable', 'string', 'max:1000'],
            'waka_name' => ['nullable', 'string', 'max:255'],
            'waka_nip' => ['nullable', 'string', 'max:255'],
            'kepsek_name' => ['nullable', 'string', 'max:255'],
            'kepsek_nip' => ['nullable', 'string', 'max:255'],
            'letter_number_format' => ['required', 'string', 'max:255'],
            'kop_surat' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'waka_signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'kepsek_signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];
    }
}
