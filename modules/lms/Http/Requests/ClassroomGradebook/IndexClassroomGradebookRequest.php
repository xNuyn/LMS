<?php

namespace Modules\LMS\Http\Requests\ClassroomGradebook;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;

class IndexClassroomGradebookRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom
            && ($this->user()?->can('viewAnyForClassroom', [AssignmentGrade::class, $classroom]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'assignment_id' => ['nullable', 'uuid'],
            'learner_id' => ['nullable', 'uuid'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', Rule::in([15, 25, 50, 100])],
            'search' => ['nullable', 'string', 'max:120'],
            'tab' => ['nullable', Rule::in(['all', 'graded', 'missing', 'needs_review', 'needs_revision', 'resubmitted'])],
        ];
    }
}
