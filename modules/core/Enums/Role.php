<?php

namespace Modules\Core\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case CompanyAdmin = 'company_admin';
    case Manager = 'manager';
    case Staff = 'staff';
    case Guest = 'guest';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
