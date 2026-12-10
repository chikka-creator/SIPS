<?php

namespace App\Http\Requests;

use App\Models\User;

class StoreUserRequest extends UserFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }
}
