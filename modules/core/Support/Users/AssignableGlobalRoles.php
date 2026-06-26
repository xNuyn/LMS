<?php

namespace Modules\Core\Support\Users;

use Modules\Core\Enums\Role;
use Modules\Core\Models\User;

class AssignableGlobalRoles
{
    /**
     * @return list<Role>
     */
    public function forActor(User $actor): array
    {
        if ($actor->hasRole(Role::SuperAdmin->value)) {
            return Role::cases();
        }

        if ($actor->hasRole(Role::CompanyAdmin->value)) {
            return [
                Role::Manager,
                Role::Staff,
                Role::Guest,
            ];
        }

        return [];
    }

    public function canAssign(User $actor, Role $role): bool
    {
        return collect($this->forActor($actor))
            ->contains(fn (Role $assignableRole): bool => $assignableRole === $role);
    }
}
