<?php

namespace Modules\LMS\Enums;

enum EnrollmentSourceType: string
{
    case Classroom = 'classroom';
    case Direct = 'direct';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
