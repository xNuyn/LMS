<?php

namespace Modules\LMS\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;

class StudentSubmissionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('body_md'))) {
            $this->merge(['body_md' => trim((string) $this->input('body_md'))]);
        }
    }

    public function authorize(): bool
    {
        $user = $this->user();
        $assignment = $this->route('assignment');

        return $user instanceof User
            && $assignment instanceof ClassroomAssignment
            && ClassroomMember::query()
                ->where('classroom_id', $assignment->classroom_id)
                ->where('user_id', $user->id)
                ->where('position_code', ClassroomPosition::Student)
                ->where('status', ClassroomMemberStatus::Active)
                ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => [
                'required',
                'file',
                'max:'.config('lms.assignments.max_file_size_kb', 10240),
                'mimetypes:'.config('lms.assignments.allowed_mimetypes', 'application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
                'mimes:'.config('lms.assignments.allowed_extensions', 'pdf,docx'),
            ],
            'sync_existing_files' => ['sometimes', 'boolean'],
            'existing_file_ids' => ['nullable', 'array', 'max:10'],
            'existing_file_ids.*' => ['uuid'],
            'body_md' => ['nullable', 'string', 'max:50000'],
            'file_ids' => ['prohibited'],
            'file_ids.*' => ['prohibited'],
            'action' => ['required', Rule::in(['save_draft', 'submit', 'resubmit'])],
        ];
    }
}
