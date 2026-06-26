<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;

#[Fillable(['company_id', 'classroom_id', 'assignment_id', 'learner_id', 'submission_id', 'quiz_attempt_id', 'score', 'max_score', 'passed', 'status', 'feedback_md', 'graded_by', 'graded_at', 'returned_by', 'returned_at', 'feedback_read_at'])]
class AssignmentGrade extends LmsModel
{
    protected $table = 'lms_assignment_grades';

    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return BelongsTo<ClassroomAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ClassroomAssignment::class, 'assignment_id');
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<Submission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function gradedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    /**
     * @return BelongsTo<QuizAttempt, $this>
     */
    public function quizAttempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'quiz_attempt_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'passed' => 'boolean',
            'status' => AssignmentGradeStatus::class,
            'graded_at' => 'datetime',
            'returned_at' => 'datetime',
            'feedback_read_at' => 'datetime',
        ];
    }
}
