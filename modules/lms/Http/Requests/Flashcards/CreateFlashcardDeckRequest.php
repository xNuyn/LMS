<?php

namespace Modules\LMS\Http\Requests\Flashcards;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\FlashcardDeck;

class CreateFlashcardDeckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', FlashcardDeck::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
