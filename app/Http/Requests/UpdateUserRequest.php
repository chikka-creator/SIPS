<?php

namespace App\Http\Requests;

use App\Models\User;

class UpdateUserRequest extends UserFormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User
            ? ($this->user()?->can('update', $target) ?? false)
            : false;
    }
}
