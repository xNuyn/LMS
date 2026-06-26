<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'lesson_id', 'quiz_id', 'quiz_version_id', 'quiz_snapshot_json'])]
class LessonQuizBinding extends LmsModel
{
    protected $table = 'lms_lesson_quiz_bindings';

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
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
        return $this->belongsTo(QuizVersion::class, 'quiz_version_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quiz_snapshot_json' => 'array',
        ];
    }
}
