<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\LMS\Enums\ContentStatus;

#[Fillable(['company_id', 'course_id', 'title', 'description', 'display_order', 'status'])]
class CourseModule extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_course_modules';

    protected $attributes = [
        'display_order' => 0,
        'status' => 'draft',
    ];

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'module_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'status' => ContentStatus::class,
        ];
    }
}
