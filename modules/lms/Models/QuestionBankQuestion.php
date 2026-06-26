<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuestionType;

#[Fillable(['company_id', 'subject_id', 'level_id', 'topic_id', 'parent_question_id', 'question_type', 'prompt_md', 'stimulus_json', 'choices_json', 'correct_answer_json', 'answer_schema_json', 'explanation_md', 'points', 'difficulty', 'grading_method', 'metadata_json', 'status', 'visibility', 'created_by'])]
class QuestionBankQuestion extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_question_bank_questions';

    protected $attributes = [
        'points' => 1,
        'grading_method' => 'auto',
        'status' => 'draft',
        'visibility' => 'private',
    ];

    /**
     * @return BelongsTo<QuestionSubject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(QuestionSubject::class, 'subject_id');
    }

    /**
     * @return BelongsTo<QuestionLevel, $this>
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(QuestionLevel::class, 'level_id');
    }

    /**
     * @return BelongsTo<QuestionTopic, $this>
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(QuestionTopic::class, 'topic_id');
    }

    /**
     * @return BelongsTo<QuestionBankQuestion, $this>
     */
    public function parentQuestion(): BelongsTo
    {
        return $this->belongsTo(QuestionBankQuestion::class, 'parent_question_id');
    }

    /**
     * @return HasMany<QuestionBankQuestion, $this>
     */
    public function childQuestions(): HasMany
    {
        return $this->hasMany(QuestionBankQuestion::class, 'parent_question_id');
    }

    /**
     * @return HasMany<QuestionVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(QuestionVersion::class, 'question_id');
    }

    /**
     * @return HasMany<QuizQuestionItem, $this>
     */
    public function quizItems(): HasMany
    {
        return $this->hasMany(QuizQuestionItem::class, 'question_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stimulus_json' => 'array',
            'choices_json' => 'array',
            'correct_answer_json' => 'array',
            'answer_schema_json' => 'array',
            'metadata_json' => 'array',
            'points' => 'decimal:2',
            'question_type' => QuestionType::class,
            'status' => ContentStatus::class,
        ];
    }
}
