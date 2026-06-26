<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\QuizVersion;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class QuizVersionPolicy
{
    use AuthorizesLmsCompanyScope;

    public function view(User $user, QuizVersion $version): bool
    {
        return $this->canAccessCompanyModel($user, $version, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentPublish);
    }

    public function update(User $user, QuizVersion $version): bool
    {
        return false;
    }
}
