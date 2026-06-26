<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Modules\Core\Enums\Permission;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuizType;

class IndexQuizRequest extends FormRequest
{
    private const STRUCTURE_FILTERS = [
        'has_items',
        'missing_items',
        'has_sections',
        'missing_sections',
        'has_versions',
        'missing_versions',
    ];

    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LmsContentView->value) ?? false;
    }

    /**
     * @return array{q: string, status: string, quizType: string, seriesId: string, visibility: string, structure: string, perPage: int}
     */
    public function filters(): array
    {
        $status = $this->string('status')->toString();
        $quizType = $this->string('quiz_type')->toString();
        $seriesId = $this->string('series_id')->toString();
        $visibility = $this->string('visibility')->toString();
        $structure = $this->string('structure')->toString();
        $perPage = $this->integer('per_page', 10);

        return [
            'q' => $this->string('q')->trim()->toString(),
            'status' => in_array($status, ContentStatus::values(), true) ? $status : 'all',
            'quizType' => in_array($quizType, QuizType::values(), true) ? $quizType : 'all',
            'seriesId' => Str::isUuid($seriesId) ? $seriesId : 'all',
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
