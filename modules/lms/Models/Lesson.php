<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\LessonType;

#[Fillable(['company_id', 'course_id', 'module_id', 'title', 'slug', 'lesson_type', 'display_order', 'estimated_duration_minutes', 'is_free_preview', 'status'])]
class Lesson extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_lessons';

    protected $attributes = [
        'display_order' => 0,
        'is_free_preview' => false,
        'status' => 'draft',
    ];

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<CourseModule, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'module_id');
    }

    /**
     * @return HasOne<LessonText, $this>
     */
    public function textContent(): HasOne
    {
        return $this->hasOne(LessonText::class);
    }

    /**
     * @return HasOne<LessonEmbed, $this>
     */
    public function embedContent(): HasOne
    {
        return $this->hasOne(LessonEmbed::class);
    }

    /**
     * @return HasOne<LessonFlashcardBinding, $this>
     */
    public function flashcardBinding(): HasOne
    {
        return $this->hasOne(LessonFlashcardBinding::class);
    }

    /**
     * @return HasOne<LessonSlideshowBinding, $this>
     */
    public function slideshowBinding(): HasOne
    {
        return $this->hasOne(LessonSlideshowBinding::class);
    }

    /**
     * @return HasOne<LessonQuizBinding, $this>
     */
    public function quizBinding(): HasOne
    {
        return $this->hasOne(LessonQuizBinding::class);
    }

    /**
     * @return BelongsToMany<ContentSeries, $this>
     */
    public function contentSeries(): BelongsToMany
    {
        return $this->belongsToMany(ContentSeries::class, 'lms_content_series_lessons', 'lesson_id', 'series_id')
            ->withPivot(['display_order', 'is_primary', 'card_count', 'metadata_json'])
            ->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'estimated_duration_minutes' => 'integer',
            'is_free_preview' => 'boolean',
            'lesson_type' => LessonType::class,
            'status' => ContentStatus::class,
        ];
    }
}
