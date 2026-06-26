<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class QuizPolicy
{
    use AuthorizesLmsCompanyScope;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, Permission::LmsContentView);
    }

    public function view(User $user, Quiz $quiz): bool
    {
        return $this->canAccessCompanyModel($user, $quiz, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentCreate);
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return $quiz->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $quiz, Permission::LmsContentUpdate);
    }

    public function publish(User $user, Quiz $quiz): bool
    {
        return $quiz->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $quiz, Permission::LmsContentPublish);
    }

    public function archive(User $user, Quiz $quiz): bool
    {
        return $quiz->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $quiz, Permission::LmsContentArchive);
    }
}
