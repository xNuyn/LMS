<?php

namespace Modules\LMS\Http\Requests\ClassroomGradebook;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;

class ShowQuizGradeReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $grade = $this->route('grade');

        return $classroom instanceof Classroom
            && $grade instanceof AssignmentGrade
            && $grade->classroom_id === $classroom->id
            && $grade->quiz_attempt_id !== null
            && ($this->user()?->can('update', $grade) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
