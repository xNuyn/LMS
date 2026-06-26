<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Core\Models\User;
use Modules\LMS\Enums\SubmissionStatus;

#[Fillable(['company_id', 'classroom_id', 'assignment_id', 'quiz_attempt_id', 'learner_id', 'attempt_no', 'is_current', 'status', 'body_md', 'submitted_at', 'returned_at'])]
class Submission extends LmsModel
{
    protected $table = 'lms_submissions';

    protected $attributes = [
        'attempt_no' => 1,
        'is_current' => true,
        'status' => 'draft',
    ];

    /**
     * @return BelongsTo<ClassroomAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ClassroomAssignment::class, 'assignment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    /**
     * @return BelongsTo<QuizAttempt, $this>
     */
    public function quizAttempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'quiz_attempt_id');
    }

    /**
     * @return HasOne<AssignmentGrade, $this>
     */
    public function grade(): HasOne
    {
        return $this->hasOne(AssignmentGrade::class);
    }

    /**
     * @return HasMany<SubmissionFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt_no' => 'integer',
            'is_current' => 'boolean',
            'status' => SubmissionStatus::class,
            'submitted_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }
}
