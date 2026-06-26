<?php

namespace Modules\LMS\Http\Requests\ClassroomCurriculum;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;

class IndexClassroomCurriculumRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom
            && ($this->user()?->can('create', [ClassroomCourse::class, $classroom]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
