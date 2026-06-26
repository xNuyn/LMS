<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Modules\LMS\Enums\EnrollmentSourceType;
use Modules\LMS\Enums\EnrollmentStatus;

#[Fillable(['company_id', 'user_id', 'course_id', 'classroom_id', 'classroom_course_id', 'source_type', 'status', 'enrolled_at', 'completed_at'])]
class Enrollment extends LmsModel
{
    protected $table = 'lms_enrollments';

    protected $attributes = [
        'source_type' => 'classroom',
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_type' => EnrollmentSourceType::class,
            'status' => EnrollmentStatus::class,
            'enrolled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
