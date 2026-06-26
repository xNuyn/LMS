<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'deck_id', 'front_md', 'back_md', 'hint_md', 'media_json', 'display_order'])]
class FlashcardCard extends LmsModel
{
    protected $table = 'lms_flashcard_cards';

    /**
     * @return BelongsTo<FlashcardDeck, $this>
     */
    public function deck(): BelongsTo
    {
        return $this->belongsTo(FlashcardDeck::class, 'deck_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'media_json' => 'array',
            'display_order' => 'integer',
        ];
    }
}
