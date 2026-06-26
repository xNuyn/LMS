<?php

namespace Modules\LMS\Enums;

enum QuizQuestionItemType: string
{
    case FixedQuestion = 'fixed_question';
    case QuestionPool = 'question_pool';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
