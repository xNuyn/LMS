<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuizType;

#[Fillable(['company_id', 'title', 'description', 'quiz_type', 'status', 'visibility', 'created_by', 'published_at'])]
class Quiz extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_quizzes';

    protected $attributes = [
        'quiz_type' => 'checkpoint',
        'status' => 'draft',
        'visibility' => 'private',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasOne<QuizSetting, $this>
     */
    public function settings(): HasOne
    {
        return $this->hasOne(QuizSetting::class);
    }

    /**
     * @return HasMany<QuizSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(QuizSection::class);
    }

    /**
     * @return HasMany<QuizQuestionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuizQuestionItem::class);
    }

    /**
     * @return HasMany<QuizVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(QuizVersion::class);
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * @return BelongsToMany<ContentSeries, $this>
     */
    public function contentSeries(): BelongsToMany
    {
        return $this->belongsToMany(ContentSeries::class, 'lms_content_series_quizzes', 'quiz_id', 'series_id')
            ->withPivot(['display_order', 'is_primary', 'question_count', 'metadata_json'])
            ->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quiz_type' => QuizType::class,
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
    }
}
