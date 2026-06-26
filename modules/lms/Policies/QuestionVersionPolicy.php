<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class QuestionVersionPolicy
{
    use AuthorizesLmsCompanyScope;

    public function view(User $user, QuestionVersion $version): bool
    {
        return $this->canAccessCompanyModel($user, $version, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentUpdate);
    }

    public function update(User $user, QuestionVersion $version): bool
    {
        return false;
    }
}
