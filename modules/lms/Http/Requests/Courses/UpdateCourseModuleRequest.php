<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;

class UpdateCourseModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');
        $module = $this->route('module');

        return $course instanceof Course
            && $module instanceof CourseModule
            && $module->course_id === $course->id
            && ($this->user()?->can('update', $module) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
