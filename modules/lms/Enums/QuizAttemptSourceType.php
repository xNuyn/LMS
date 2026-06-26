<?php

namespace Modules\LMS\Enums;

enum QuizAttemptSourceType: string
{
    case Lesson = 'lesson';
    case Assignment = 'assignment';
    case ManualPreview = 'manual_preview';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
