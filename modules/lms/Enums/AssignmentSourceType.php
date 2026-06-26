<?php

namespace Modules\LMS\Enums;

enum AssignmentSourceType: string
{
    case Manual = 'manual';
    case Quiz = 'quiz';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
