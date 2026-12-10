<?php

namespace App\Http\Requests;

class UpdateOrganizationRequest extends OrganizationFormRequest
{
    public function authorize(): bool
    {
        $organization = $this->route('organization');

        return $this->user()?->can('update', $organization) ?? false;
    }
}
