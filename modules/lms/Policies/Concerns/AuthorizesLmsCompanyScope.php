<?php

namespace Modules\LMS\Policies\Concerns;

use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Models\User;
use Modules\LMS\Models\LmsModel;

trait AuthorizesLmsCompanyScope
{
    protected function hasPermission(User $user, Permission $permission): bool
    {
        return $user->can($permission->value);
    }

    protected function canCreateForCompany(User $user, Permission $permission): bool
    {
        return $this->hasPermission($user, $permission)
            && ($user->company_id !== null || $user->hasRole(Role::SuperAdmin->value));
    }

    protected function canAccessCompanyModel(User $user, LmsModel $model, Permission $permission): bool
    {
        return $this->hasPermission($user, $permission)
            && $this->sameCompanyOrSuperAdmin($user, $model);
    }

    protected function sameCompanyOrSuperAdmin(User $user, LmsModel $model): bool
    {
        $companyId = $model->getAttribute('company_id');

        return $this->sameCompanyIdOrSuperAdmin($user, is_string($companyId) ? $companyId : null);
    }

    protected function sameCompanyIdOrSuperAdmin(User $user, ?string $companyId): bool
    {
        return $user->hasRole(Role::SuperAdmin->value)
            || ($user->company_id !== null && $user->company_id === $companyId);
    }
}
