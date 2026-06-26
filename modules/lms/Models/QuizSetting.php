<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'quiz_id', 'time_limit_minutes', 'attempt_limit', 'available_from', 'available_until', 'shuffle_questions', 'shuffle_choices', 'randomize_sections', 'pass_score', 'grading_mode', 'question_selection_mode', 'question_count', 'show_result_policy', 'review_policy_json'])]
class QuizSetting extends LmsModel
{
    protected $table = 'lms_quiz_settings';

    protected $attributes = [
        'shuffle_questions' => false,
        'shuffle_choices' => false,
        'randomize_sections' => false,
        'grading_mode' => 'auto',
        'question_selection_mode' => 'fixed',
        'show_result_policy' => 'after_submit',
    ];

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'time_limit_minutes' => 'integer',
            'attempt_limit' => 'integer',
            'available_from' => 'datetime',
            'available_until' => 'datetime',
            'shuffle_questions' => 'boolean',
            'shuffle_choices' => 'boolean',
            'randomize_sections' => 'boolean',
            'pass_score' => 'decimal:2',
            'question_count' => 'integer',
            'review_policy_json' => 'array',
        ];
    }
}
