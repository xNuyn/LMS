<?php

namespace Modules\LMS\Http\Requests\ClassroomGradebook;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;

class ReturnAssignmentGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $grade = $this->route('grade');

        return $classroom instanceof Classroom
            && $grade instanceof AssignmentGrade
            && $grade->classroom_id === $classroom->id
            && ($this->user()?->can('returnFeedback', $grade) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
