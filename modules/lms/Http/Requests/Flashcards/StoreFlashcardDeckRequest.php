<?php

namespace Modules\LMS\Http\Requests\Flashcards;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Models\FlashcardDeck;

class StoreFlashcardDeckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', FlashcardDeck::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash:ascii',
                Rule::unique('lms_flashcard_decks', 'slug')
                    ->where(fn ($query) => $query->where('company_id', app(CompanyContext::class)->id())),
            ],
            'description' => ['nullable', 'string'],
            'language' => ['nullable', 'string', 'max:20'],
            'visibility' => ['required', Rule::in(['private', 'company', 'organization', 'public'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => str((string) $this->input('slug', $this->input('title')))->slug()->toString(),
        ]);
    }
}
