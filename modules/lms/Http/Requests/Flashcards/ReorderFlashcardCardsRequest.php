<?php

namespace Modules\LMS\Http\Requests\Flashcards;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Models\FlashcardDeck;

class ReorderFlashcardCardsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $deck = $this->route('deck');

        return $deck instanceof FlashcardDeck
            && ($this->user()?->can('update', $deck) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $deck = $this->route('deck');
        $deckId = $deck instanceof FlashcardDeck ? $deck->id : null;

        return [
            'cards' => ['required', 'array', 'min:1'],
            'cards.*.id' => [
                'required',
                'uuid',
                Rule::exists('lms_flashcard_cards', 'id')
                    ->where(fn ($query) => $query
                        ->where('company_id', app(CompanyContext::class)->id())
                        ->where('deck_id', $deckId)),
            ],
            'cards.*.display_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
