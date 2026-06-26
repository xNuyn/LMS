<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'subject_id', 'name', 'code', 'description', 'display_order'])]
class QuestionTopic extends LmsModel
{
    protected $table = 'lms_question_topics';

    /**
     * @return BelongsTo<QuestionSubject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(QuestionSubject::class, 'subject_id');
    }

    /**
     * @return HasMany<QuestionBankQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(QuestionBankQuestion::class, 'topic_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
        ];
    }
}
