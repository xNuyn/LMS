<?php

namespace Modules\LMS\Http\Requests\ClassroomCurriculum;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LMS\Enums\ClassroomCourseStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;

class UpdateClassroomCurriculumRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $curriculum = $this->route('curriculum');

        return $classroom instanceof Classroom
            && $curriculum instanceof ClassroomCourse
            && $curriculum->classroom_id === $classroom->id
            && ($this->user()?->can('update', $curriculum) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', 'string', Rule::in(ClassroomCourseStatus::values())],
        ];
    }
}
