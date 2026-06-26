<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Modules\LMS\Enums\LessonAttemptStatus;

#[Fillable(['company_id', 'user_id', 'course_id', 'lesson_id', 'classroom_id', 'classroom_course_id', 'status', 'started_at', 'completed_at', 'time_spent_seconds', 'metadata_json'])]
class LessonAttempt extends LmsModel
{
    protected $table = 'lms_lesson_attempts';

    protected $attributes = [
        'status' => 'started',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LessonAttemptStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'time_spent_seconds' => 'integer',
            'metadata_json' => 'array',
        ];
    }
}
