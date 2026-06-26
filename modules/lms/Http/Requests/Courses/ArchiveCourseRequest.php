<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Course;

class ArchiveCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('archive', $course) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirm_archive' => ['accepted'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'confirm_archive' => $this->boolean('confirm_archive'),
        ]);
    }
}
