<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class CourseModulePolicy
{
    use AuthorizesLmsCompanyScope;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, Permission::LmsContentView);
    }

    public function view(User $user, CourseModule $module): bool
    {
        return $this->canAccessCompanyModel($user, $module, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentCreate);
    }

    public function update(User $user, CourseModule $module): bool
    {
        return $module->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $module, Permission::LmsContentUpdate);
    }

    public function archive(User $user, CourseModule $module): bool
    {
        return $module->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $module, Permission::LmsContentArchive);
    }
}
