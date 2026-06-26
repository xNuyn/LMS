<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Models\User;
use Modules\LMS\Enums\CourseRevisionStatus;

#[Fillable(['company_id', 'course_id', 'revision_no', 'title', 'snapshot_json', 'published_by', 'published_at', 'status'])]
class CourseRevision extends LmsModel
{
    protected $table = 'lms_course_revisions';

    protected $attributes = [
        'revision_no' => 1,
        'status' => 'active',
    ];

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision_no' => 'integer',
            'snapshot_json' => 'array',
            'published_at' => 'datetime',
            'status' => CourseRevisionStatus::class,
        ];
    }
}
