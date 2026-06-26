<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'name', 'code', 'description', 'display_order'])]
class QuestionLevel extends LmsModel
{
    protected $table = 'lms_question_levels';

    /**
     * @return HasMany<QuestionBankQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(QuestionBankQuestion::class, 'level_id');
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
