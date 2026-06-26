<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'name', 'code', 'description', 'display_order'])]
class QuestionSubject extends LmsModel
{
    protected $table = 'lms_question_subjects';

    /**
     * @return HasMany<QuestionTopic, $this>
     */
    public function topics(): HasMany
    {
        return $this->hasMany(QuestionTopic::class, 'subject_id');
    }

    /**
     * @return HasMany<QuestionBankQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(QuestionBankQuestion::class, 'subject_id');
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
