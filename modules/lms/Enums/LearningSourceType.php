<?php

namespace Modules\LMS\Enums;

enum LearningSourceType: string
{
    case Lesson = 'lesson';
    case Quiz = 'quiz';
    case ClassroomCourse = 'classroom_course';
    case Manual = 'manual';
    case External = 'external';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
