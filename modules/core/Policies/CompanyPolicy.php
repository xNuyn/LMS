<?php

namespace Modules\Core\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;

class CompanyPolicy
{
    public function view(User $user, Company $company): bool
    {
        return $user->company_id === $company->id
            && $user->can(Permission::CompanyView->value);
    }

    public function update(User $user, Company $company): bool
    {
        return $user->company_id === $company->id
            && $user->can(Permission::CompanyUpdate->value);
    }
}
