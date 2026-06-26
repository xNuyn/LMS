<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['company_id', 'subject_id', 'level_id', 'name', 'slug', 'series_type', 'skill', 'source', 'source_key', 'description', 'metadata_json'])]
class ContentSeries extends LmsModel
{
    protected $table = 'lms_content_series';

    protected $attributes = [
        'series_type' => 'legacy_series',
        'source' => 'manual',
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
     * @return BelongsToMany<Quiz, $this>
     */
    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'lms_content_series_quizzes', 'series_id', 'quiz_id')
            ->withPivot(['display_order', 'is_primary', 'question_count', 'metadata_json'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Lesson, $this>
     */
    public function lessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'lms_content_series_lessons', 'series_id', 'lesson_id')
            ->withPivot(['display_order', 'is_primary', 'card_count', 'metadata_json'])
            ->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata_json' => 'array',
        ];
    }
}
