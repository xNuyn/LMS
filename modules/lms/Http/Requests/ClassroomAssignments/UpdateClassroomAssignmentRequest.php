<?php

namespace Modules\LMS\Http\Requests\ClassroomAssignments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Models\ClassroomAssignment;

class UpdateClassroomAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->route('assignment');

        return $assignment instanceof ClassroomAssignment
            && ($this->user()?->can('update', $assignment) ?? false);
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
