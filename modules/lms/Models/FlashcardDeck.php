<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;

#[Fillable(['company_id', 'title', 'slug', 'description', 'language', 'status', 'visibility', 'created_by', 'published_at'])]
class FlashcardDeck extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_flashcard_decks';

    protected $attributes = [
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
     * @return HasMany<FlashcardCard, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(FlashcardCard::class, 'deck_id');
    }

    /**
     * @return HasMany<FlashcardDeckVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(FlashcardDeckVersion::class, 'deck_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
    }
}
