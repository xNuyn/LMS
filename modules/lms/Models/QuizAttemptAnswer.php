<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Models\User;

#[Fillable(['company_id', 'attempt_id', 'quiz_id', 'quiz_version_id', 'question_id', 'question_version_id', 'section_id', 'item_id', 'display_order', 'question_type', 'prompt_snapshot_json', 'answer_json', 'is_answered', 'is_correct', 'score', 'max_score', 'feedback_md', 'answered_at', 'save_sequence', 'graded_by', 'graded_at'])]
class QuizAttemptAnswer extends LmsModel
{
    protected $table = 'lms_quiz_attempt_answers';

    protected $attributes = [
        'is_answered' => false,
        'save_sequence' => 0,
    ];

    /**
     * @return BelongsTo<QuizAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'attempt_id');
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
     * @return BelongsTo<QuestionBankQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionBankQuestion::class);
    }

    /**
     * @return BelongsTo<QuestionVersion, $this>
     */
    public function questionVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class);
    }

    /**
     * @return BelongsTo<QuizSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(QuizSection::class);
    }

    /**
     * @return BelongsTo<QuizQuestionItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(QuizQuestionItem::class, 'item_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'prompt_snapshot_json' => 'array',
            'answer_json' => 'array',
            'is_answered' => 'boolean',
            'is_correct' => 'boolean',
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'answered_at' => 'datetime',
            'save_sequence' => 'integer',
            'graded_at' => 'datetime',
        ];
    }
}
