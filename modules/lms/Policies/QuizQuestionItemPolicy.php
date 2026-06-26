<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class QuizQuestionItemPolicy
{
    use AuthorizesLmsCompanyScope;

    public function view(User $user, QuizQuestionItem $item): bool
    {
        return $this->canAccessCompanyModel($user, $item, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentUpdate);
    }

    public function update(User $user, QuizQuestionItem $item): bool
    {
        return $this->canAccessCompanyModel($user, $item, Permission::LmsContentUpdate);
    }
}
