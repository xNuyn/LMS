<?php

namespace Modules\LMS\Enums;

enum QuizType: string
{
    case Practice = 'practice';
    case GradedQuiz = 'graded_quiz';
    case Exam = 'exam';
    case PlacementTest = 'placement_test';
    case Checkpoint = 'checkpoint';
    case Survey = 'survey';
    case Homework = 'homework';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
