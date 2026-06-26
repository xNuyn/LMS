<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;

#[Fillable(['company_id', 'classroom_id', 'title', 'description', 'source_type', 'source_id', 'source_version_id', 'source_snapshot_json', 'due_at', 'max_score', 'pass_score', 'status', 'created_by', 'published_at'])]
class ClassroomAssignment extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_classroom_assignments';

    protected $attributes = [
        'source_type' => 'manual',
        'status' => 'draft',
    ];

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return HasMany<Submission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'assignment_id');
    }

    /**
     * @return HasMany<AssignmentGrade, $this>
     */
    public function grades(): HasMany
    {
        return $this->hasMany(AssignmentGrade::class, 'assignment_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_snapshot_json' => 'array',
            'due_at' => 'datetime',
            'max_score' => 'decimal:2',
            'pass_score' => 'decimal:2',
            'source_type' => AssignmentSourceType::class,
            'status' => AssignmentStatus::class,
            'published_at' => 'datetime',
        ];
    }
}
