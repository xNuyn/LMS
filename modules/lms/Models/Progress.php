<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Modules\LMS\Enums\ProgressStatus;

#[Fillable(['company_id', 'user_id', 'course_id', 'classroom_id', 'progress_percent', 'completed_lessons', 'total_lessons', 'last_activity_at', 'status'])]
class Progress extends LmsModel
{
    protected $table = 'lms_progress';

    protected $attributes = [
        'progress_percent' => 0,
        'completed_lessons' => 0,
        'total_lessons' => 0,
        'status' => 'not_started',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'progress_percent' => 'decimal:2',
            'completed_lessons' => 'integer',
            'total_lessons' => 'integer',
            'last_activity_at' => 'datetime',
            'status' => ProgressStatus::class,
        ];
    }
}
