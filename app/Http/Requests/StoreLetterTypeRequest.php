<?php

namespace App\Http\Requests;

use App\Models\LetterType;

class StoreLetterTypeRequest extends LetterTypeFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LetterType::class) ?? false;
    }
}
