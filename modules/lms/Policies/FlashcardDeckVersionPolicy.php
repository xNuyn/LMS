<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\FlashcardDeckVersion;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class FlashcardDeckVersionPolicy
{
    use AuthorizesLmsCompanyScope;

    public function view(User $user, FlashcardDeckVersion $version): bool
    {
        return $this->canAccessCompanyModel($user, $version, Permission::LmsContentView);
    }
}
