<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\LMS\Enums\ClassroomCourseStatus;

#[Fillable(['company_id', 'classroom_id', 'course_id', 'course_revision_id', 'course_snapshot_json', 'display_order', 'starts_at', 'ends_at', 'status', 'created_by'])]
class ClassroomCourse extends LmsModel
{
    protected $table = 'lms_classroom_courses';

    protected $attributes = [
        'display_order' => 0,
        'status' => 'active',
    ];

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<CourseRevision, $this>
     */
    public function courseRevision(): BelongsTo
    {
        return $this->belongsTo(CourseRevision::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'course_snapshot_json' => 'array',
            'display_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => ClassroomCourseStatus::class,
        ];
    }
}
