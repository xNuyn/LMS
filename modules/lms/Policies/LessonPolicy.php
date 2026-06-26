<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class LessonPolicy
{
    use AuthorizesLmsCompanyScope;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, Permission::LmsContentView);
    }

    public function view(User $user, Lesson $lesson): bool
    {
        return $this->canAccessCompanyModel($user, $lesson, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentCreate);
    }

    public function update(User $user, Lesson $lesson): bool
    {
        return $lesson->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $lesson, Permission::LmsContentUpdate);
    }

    public function archive(User $user, Lesson $lesson): bool
    {
        return $lesson->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $lesson, Permission::LmsContentArchive);
    }
}
