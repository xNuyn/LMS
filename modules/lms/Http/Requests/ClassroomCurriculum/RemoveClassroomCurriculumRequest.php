<?php

namespace Modules\LMS\Http\Requests\ClassroomCurriculum;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;

class RemoveClassroomCurriculumRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
