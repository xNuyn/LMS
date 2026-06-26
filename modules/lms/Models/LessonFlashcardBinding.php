<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'lesson_id', 'flashcard_deck_id', 'flashcard_deck_version_id', 'flashcard_snapshot_json'])]
class LessonFlashcardBinding extends LmsModel
{
    protected $table = 'lms_lesson_flashcard_bindings';

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<FlashcardDeck, $this>
     */
    public function flashcardDeck(): BelongsTo
    {
        return $this->belongsTo(FlashcardDeck::class, 'flashcard_deck_id');
    }

    /**
     * @return BelongsTo<FlashcardDeckVersion, $this>
     */
    public function flashcardDeckVersion(): BelongsTo
    {
        return $this->belongsTo(FlashcardDeckVersion::class, 'flashcard_deck_version_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'flashcard_snapshot_json' => 'array',
        ];
    }
}
