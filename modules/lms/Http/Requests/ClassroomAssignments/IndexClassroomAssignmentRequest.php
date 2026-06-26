<?php

namespace Modules\LMS\Http\Requests\ClassroomAssignments;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;

class IndexClassroomAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom
            && ($this->user()?->can('createForClassroom', [ClassroomAssignment::class, $classroom]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
