<?php

namespace Modules\LMS\Enums;

enum LessonType: string
{
    case Text = 'text';
    case Embed = 'embed';
    case Quiz = 'quiz';
    case Flashcard = 'flashcard';
    case Slideshow = 'slideshow';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
