<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Core\Models\User;
use Modules\LMS\Enums\QuizAttemptSourceType;
use Modules\LMS\Enums\QuizAttemptStatus;

#[Fillable(['company_id', 'classroom_id', 'classroom_course_id', 'course_id', 'lesson_id', 'assignment_id', 'quiz_id', 'quiz_version_id', 'learner_id', 'attempt_no', 'source_type', 'status', 'started_at', 'last_saved_at', 'submitted_at', 'graded_at', 'score_released_at', 'expires_at', 'time_spent_seconds', 'score', 'max_score', 'passed', 'quiz_snapshot_json', 'settings_snapshot_json', 'question_order_json', 'metadata_json'])]
class QuizAttempt extends LmsModel
{
    protected $table = 'lms_quiz_attempts';

    protected $attributes = [
        'source_type' => 'lesson',
        'status' => 'in_progress',
    ];

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<ClassroomCourse, $this>
     */
    public function classroomCourse(): BelongsTo
    {
        return $this->belongsTo(ClassroomCourse::class);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<ClassroomAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ClassroomAssignment::class);
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return BelongsTo<QuizVersion, $this>
     */
    public function quizVersion(): BelongsTo
    {
        return $this->belongsTo(QuizVersion::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    /**
     * @return HasMany<QuizAttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class, 'attempt_id');
    }

    /**
     * @return HasOne<AssignmentGrade, $this>
     */
    public function assignmentGrade(): HasOne
    {
        return $this->hasOne(AssignmentGrade::class, 'quiz_attempt_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_saved_at' => 'datetime',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
            'score_released_at' => 'datetime',
            'expires_at' => 'datetime',
            'time_spent_seconds' => 'integer',
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'passed' => 'boolean',
            'source_type' => QuizAttemptSourceType::class,
            'status' => QuizAttemptStatus::class,
            'quiz_snapshot_json' => 'array',
            'settings_snapshot_json' => 'array',
            'question_order_json' => 'array',
            'metadata_json' => 'array',
        ];
    }
}
