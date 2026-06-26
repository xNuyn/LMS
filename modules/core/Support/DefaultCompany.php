<?php

namespace Modules\Core\Support;

use Modules\Core\Models\Company;

class DefaultCompany
{
    public const NAME = 'OpenDev';

    public const SLUG = 'opendev';

    public function resolve(): Company
    {
        $company = Company::withTrashed()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'name' => self::NAME,
                'is_active' => true,
                'settings' => [],
            ],
        );

        if ($company->trashed()) {
            $company->restore();
        }

        return $company;
    }
}
