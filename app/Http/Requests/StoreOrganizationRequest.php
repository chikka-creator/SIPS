<?php

namespace App\Http\Requests;

use App\Models\Organization;

class StoreOrganizationRequest extends OrganizationFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Organization::class) ?? false;
    }
}
