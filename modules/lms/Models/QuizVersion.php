<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Models\User;

#[Fillable(['company_id', 'quiz_id', 'version_no', 'snapshot_json', 'created_by', 'created_at'])]
class QuizVersion extends LmsModel
{
    public const UPDATED_AT = null;

    protected $table = 'lms_quiz_versions';

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<LessonQuizBinding, $this>
     */
    public function lessonBindings(): HasMany
    {
        return $this->hasMany(LessonQuizBinding::class, 'quiz_version_id');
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
