<?php

namespace App\Http\Requests;

use App\Models\Letter;
use App\Models\Organization;
use App\Policies\LetterPolicy;

class UpdateLetterRequest extends LetterFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $letter = $this->route('letter');

        if (! $user || ! $letter instanceof Letter) {
            return false;
        }

        if (! $user->can('update', $letter)) {
            return false;
        }

        // Perpindahan organisasi saat edit juga harus lolos aturan buat-surat.
        $organizationId = $this->input('organization_id', $letter->organization_id);
        $organization = is_numeric($organizationId)
            ? Organization::query()->find($organizationId)
            : null;

        if (! $organization) {
            return true;
        }

        return app(LetterPolicy::class)->createForOrganization($user, $organization);
    }
}
