<?php

namespace Modules\LMS\Http\Requests\ClassroomCurriculum;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;

class ReorderClassroomCurriculumRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom
            && ($this->user()?->can('create', [ClassroomCourse::class, $classroom]) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'uuid', 'exists:lms_classroom_courses,id'],
            'items.*.display_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
