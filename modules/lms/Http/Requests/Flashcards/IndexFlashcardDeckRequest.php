<?php

namespace Modules\LMS\Http\Requests\Flashcards;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;
use Modules\LMS\Enums\ContentStatus;

class IndexFlashcardDeckRequest extends FormRequest
{
    private const STRUCTURE_FILTERS = [
        'has_cards',
        'missing_cards',
        'has_versions',
        'missing_versions',
    ];

    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LmsContentView->value) ?? false;
    }

    /**
     * @return array{q: string, status: string, visibility: string, structure: string, perPage: int}
     */
    public function filters(): array
    {
        $status = $this->string('status')->toString();
        $visibility = $this->string('visibility')->toString();
        $structure = $this->string('structure')->toString();
        $perPage = $this->integer('per_page', 10);

        return [
            'q' => $this->string('q')->trim()->toString(),
            'status' => in_array($status, ContentStatus::values(), true) ? $status : 'all',
            'visibility' => in_array($visibility, ['private', 'company', 'organization', 'public'], true) ? $visibility : 'all',
            'structure' => in_array($structure, self::STRUCTURE_FILTERS, true) ? $structure : 'all',
            'perPage' => in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
