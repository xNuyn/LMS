<?php

namespace Modules\LMS\Enums;

enum AssignmentGradeStatus: string
{
    case Pending = 'pending';
    case Graded = 'graded';
    case Returned = 'returned';
    case NeedsRevision = 'needs_revision';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
