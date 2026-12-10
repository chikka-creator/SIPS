<?php

namespace App\Http\Requests;

use App\Models\Letter;
use App\Models\Organization;
use App\Policies\LetterPolicy;

class StoreLetterRequest extends LetterFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('create', Letter::class)) {
            return false;
        }

        $organizationId = $this->input('organization_id');
        $organization = is_numeric($organizationId)
            ? Organization::query()->find($organizationId)
            : null;

        // Organisasi tidak ada/tidak valid: biarkan validasi menolaknya.
        if (! $organization) {
            return true;
        }

        // Method policy ini menerima Organization, sehingga Gate::can()
        // tidak dapat menemukannya lewat model organisasi — panggil
        // LetterPolicy secara langsung.
        return app(LetterPolicy::class)->createForOrganization($user, $organization);
    }
}
