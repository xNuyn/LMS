<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class CourseRevisionPolicy
{
    use AuthorizesLmsCompanyScope;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, Permission::LmsContentView);
    }

    public function view(User $user, CourseRevision $revision): bool
    {
        return $this->canAccessCompanyModel($user, $revision, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentPublish);
    }

    public function update(User $user, CourseRevision $revision): bool
    {
        return false;
    }

    public function archive(User $user, CourseRevision $revision): bool
    {
        return $this->canAccessCompanyModel($user, $revision, Permission::LmsContentArchive);
    }
}
