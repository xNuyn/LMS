<?php

namespace Modules\LMS\Enums;

enum ClassroomCourseStatus: string
{
    case Active = 'active';
    case Closed = 'closed';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
