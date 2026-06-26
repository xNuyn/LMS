<?php

namespace Modules\LMS\Enums;

enum CourseRevisionStatus: string
{
    case Active = 'active';
    case Superseded = 'superseded';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
