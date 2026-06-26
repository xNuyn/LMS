<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Course;

class PublishCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('publish', $course) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirm_publish' => ['accepted'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'confirm_publish' => $this->boolean('confirm_publish'),
        ]);
    }
}
