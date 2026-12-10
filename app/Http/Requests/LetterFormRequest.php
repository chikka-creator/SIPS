<?php

namespace App\Http\Requests;

use App\Enums\LetterMode;
use App\Models\Letter;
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
        $mode = LetterMode::tryFrom((string) $this->input('mode', ''));
        $isUpload = $mode === LetterMode::Upload;

        $routeLetter = $this->route('letter');
        $existingFilePath = $routeLetter instanceof Letter ? $routeLetter->file_path : null;

        // Mode upload: file wajib saat membuat baru; saat mengubah boleh
        // dikosongkan bila file lama sudah ada.
        $fileRequired = $isUpload && empty($existingFilePath);

        return [
            'mode' => ['required', Rule::in(LetterMode::values())],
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

            // File utama khusus mode upload (PDF/DOC/DOCX, maks 5 MB).
            'file' => [
                $fileRequired ? 'required' : 'nullable',
                'file',
                'mimes:pdf,doc,docx',
                'max:5120',
            ],

            // Lampiran tambahan untuk semua mode.
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx', 'max:5120'],

            // Deskripsi pada mode form; ringkasan pada mode upload.
            'content.description' => ['required', 'string'],
            // Penanggung jawab hanya wajib pada mode form (metadata minimal upload tidak mewajibkannya).
            'content.person_in_charge' => [$isUpload ? 'nullable' : 'required', 'string', 'max:255'],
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
