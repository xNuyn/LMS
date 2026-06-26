<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Models\User;

#[Fillable(['company_id', 'question_id', 'version_no', 'snapshot_json', 'created_by', 'created_at'])]
class QuestionVersion extends LmsModel
{
    public const UPDATED_AT = null;

    protected $table = 'lms_question_versions';

    /**
     * @return BelongsTo<QuestionBankQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionBankQuestion::class, 'question_id');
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
            'version_no' => 'integer',
            'snapshot_json' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
