<?php

namespace Modules\Core\Services\Logging;

use Illuminate\Support\Facades\Context;
use Modules\Core\Models\User;

class RequestLogContext
{
    public function setUser(?User $user): void
    {
        if (! $user instanceof User) {
            Context::forget(['user_id', 'company_id']);

            return;
        }

        Context::add([
            'user_id' => $user->id,
            'company_id' => $user->company?->id,
        ]);
    }
}
