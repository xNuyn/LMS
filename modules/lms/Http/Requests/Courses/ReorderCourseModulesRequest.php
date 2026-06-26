<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Course;

class ReorderCourseModulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('update', $course) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'modules' => ['required', 'array', 'min:1'],
            'modules.*.id' => ['required', 'uuid'],
            'modules.*.display_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
