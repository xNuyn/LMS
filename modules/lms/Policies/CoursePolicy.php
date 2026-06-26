<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\Course;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class CoursePolicy
{
    use AuthorizesLmsCompanyScope;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, Permission::LmsContentView);
    }

    public function view(User $user, Course $course): bool
    {
        return $this->canAccessCompanyModel($user, $course, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentCreate);
    }

    public function update(User $user, Course $course): bool
    {
        return $course->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $course, Permission::LmsContentUpdate);
    }

    public function publish(User $user, Course $course): bool
    {
        return $course->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $course, Permission::LmsContentPublish);
    }

    public function archive(User $user, Course $course): bool
    {
        return $course->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $course, Permission::LmsContentArchive);
    }

    public function restore(User $user, Course $course): bool
    {
        return $course->getAttribute('status') === ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $course, Permission::LmsContentArchive);
    }
}
