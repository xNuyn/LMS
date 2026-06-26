<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Models\User;

#[Fillable(['company_id', 'deck_id', 'version_no', 'snapshot_json', 'created_by', 'created_at'])]
class FlashcardDeckVersion extends LmsModel
{
    public const UPDATED_AT = null;

    protected $table = 'lms_flashcard_deck_versions';

    /**
     * @return BelongsTo<FlashcardDeck, $this>
     */
    public function deck(): BelongsTo
    {
        return $this->belongsTo(FlashcardDeck::class, 'deck_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<LessonFlashcardBinding, $this>
     */
    public function lessonBindings(): HasMany
    {
        return $this->hasMany(LessonFlashcardBinding::class, 'flashcard_deck_version_id');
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
