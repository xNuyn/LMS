<?php

namespace Modules\LMS\Http\Requests\Flashcards;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\FlashcardDeck;

class UpdateFlashcardCardRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'media_json' => $this->normalizedMediaJson(),
        ]);
    }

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
        return [
            'front_md' => ['required', 'string'],
            'back_md' => ['required', 'string'],
            'hint_md' => ['nullable', 'string'],
            'media_json' => ['nullable', 'array'],
            'display_order' => ['required', 'integer', 'min:0'],
        ];
    }

    private function normalizedMediaJson(): mixed
    {
        $mediaJson = $this->input('media_json');

        if (! is_string($mediaJson)) {
            return $mediaJson;
        }

        if (trim($mediaJson) === '') {
            return [];
        }

        $decoded = json_decode($mediaJson, true);

        return is_array($decoded) ? $decoded : $mediaJson;
    }
}
