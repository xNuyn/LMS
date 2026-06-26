<?php

namespace Modules\LMS\Http\Requests\Flashcards;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\FlashcardDeck;

class ArchiveFlashcardDeckRequest extends FormRequest
{
    public function authorize(): bool
    {
        $deck = $this->route('deck');

        return $deck instanceof FlashcardDeck
            && ($this->user()?->can('archive', $deck) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
