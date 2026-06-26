<?php

namespace Modules\LMS\Http\Requests\ClassroomAssignments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;

class StoreClassroomAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom
            && ($this->user()?->can('createForClassroom', [ClassroomAssignment::class, $classroom]) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'source_type' => ['required', 'string', Rule::in(AssignmentSourceType::values())],
            'source_id' => ['nullable', 'uuid'],
            'source_version_id' => ['nullable', 'uuid'],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['nullable', 'numeric', 'min:0'],
            'pass_score' => ['nullable', 'numeric', 'min:0', 'lte:max_score'],
        ];
    }
}
