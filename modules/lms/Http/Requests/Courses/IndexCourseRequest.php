<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;
use Modules\LMS\Enums\ContentStatus;

class IndexCourseRequest extends FormRequest
{
    private const DEFAULT_PAGE_SIZE = 10;

    private const PAGE_SIZE_OPTIONS = [10, 20, 30, 40, 50, 100];

    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LmsContentView->value) ?? false;
    }

    /**
     * @return array{q: string, status: string, language: string, difficulty: string, perPage: int}
     */
    public function filters(): array
    {
        $status = $this->string('status')->toString();
        $perPage = $this->integer('per_page', self::DEFAULT_PAGE_SIZE);

        return [
            'q' => $this->string('q')->trim()->toString(),
            'status' => in_array($status, ContentStatus::values(), true) ? $status : 'all',
            'language' => $this->filterValue('language', 20),
            'difficulty' => $this->filterValue('difficulty', 50),
            'perPage' => in_array($perPage, self::PAGE_SIZE_OPTIONS, true) ? $perPage : self::DEFAULT_PAGE_SIZE,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    private function filterValue(string $key, int $maxLength): string
    {
        $value = $this->string($key)->trim()->toString();

        if ($value === '' || mb_strlen($value) > $maxLength) {
            return 'all';
        }

        return $value;
    }
}
