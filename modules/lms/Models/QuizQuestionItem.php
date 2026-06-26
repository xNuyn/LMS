<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\LMS\Enums\QuizQuestionItemType;

#[Fillable(['company_id', 'quiz_id', 'section_id', 'item_type', 'question_id', 'question_version_id', 'pool_filter_json', 'draw_count', 'display_order', 'points', 'is_required', 'settings_json'])]
class QuizQuestionItem extends LmsModel
{
    protected $table = 'lms_quiz_question_items';

    protected $attributes = [
        'item_type' => 'fixed_question',
        'display_order' => 0,
        'is_required' => true,
    ];

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return BelongsTo<QuizSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(QuizSection::class, 'section_id');
    }

    /**
     * @return BelongsTo<QuestionBankQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionBankQuestion::class, 'question_id');
    }

    /**
     * @return BelongsTo<QuestionVersion, $this>
     */
    public function questionVersion(): BelongsTo
    {
        return $this->belongsTo(QuestionVersion::class, 'question_version_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_type' => QuizQuestionItemType::class,
            'pool_filter_json' => 'array',
            'draw_count' => 'integer',
            'display_order' => 'integer',
            'points' => 'decimal:2',
            'is_required' => 'boolean',
            'settings_json' => 'array',
        ];
    }
}
