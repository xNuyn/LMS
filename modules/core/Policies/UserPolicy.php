<?php

namespace Modules\Core\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::UsersView->value);
    }

    public function view(User $user, User $targetUser): bool
    {
        return $user->company_id === $targetUser->company_id
            && $user->can(Permission::UsersView->value);
    }

    public function update(User $user, User $targetUser): bool
    {
        return $user->company_id === $targetUser->company_id
            && $this->canManageTarget($user, $targetUser)
            && $user->can(Permission::UsersUpdate->value);
    }

    public function deactivate(User $user, User $targetUser): bool
    {
        return $user->company_id === $targetUser->company_id
            && $user->id !== $targetUser->id
            && $this->canManageTarget($user, $targetUser)
            && $user->can(Permission::UsersDeactivate->value);
    }

    public function assignRoles(User $user, User $targetUser): bool
    {
        return $user->company_id === $targetUser->company_id
            && $this->canManageTarget($user, $targetUser)
            && $user->can(Permission::UsersAssignRoles->value);
    }

    private function canManageTarget(User $user, User $targetUser): bool
    {
        if ($user->hasRole(Role::SuperAdmin->value)) {
            return true;
        }

        return ! $targetUser->hasAnyRole([
            Role::SuperAdmin->value,
            Role::CompanyAdmin->value,
        ]);
    }
}
