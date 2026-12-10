<?php

namespace App\Http\Requests;

use App\Models\LetterType;

class UpdateLetterTypeRequest extends LetterTypeFormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('letter_type');

        return $target instanceof LetterType
            ? ($this->user()?->can('update', $target) ?? false)
            : false;
    }
}
