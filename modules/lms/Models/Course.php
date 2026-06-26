<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;

#[Fillable(['company_id', 'title', 'slug', 'subtitle', 'description', 'cover_media_id', 'language', 'difficulty', 'estimated_duration_minutes', 'status', 'created_by', 'updated_by', 'published_at', 'archived_at'])]
class Course extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_courses';

    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return BelongsTo<MediaAsset, $this>
     */
    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany<CourseModule, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class);
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * @return HasMany<CourseRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(CourseRevision::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_duration_minutes' => 'integer',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }
}
