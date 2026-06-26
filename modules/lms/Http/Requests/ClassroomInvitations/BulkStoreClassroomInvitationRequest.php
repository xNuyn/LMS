<?php

namespace Modules\LMS\Http\Requests\ClassroomInvitations;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomInvitation;

class BulkStoreClassroomInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom
            && ($this->user()?->can('create', [ClassroomInvitation::class, $classroom]) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'emails' => ['required', 'array', 'min:1', 'max:50'],
            'emails.*' => ['required', 'email:rfc,dns', 'max:255', 'distinct:ignore_case'],
            'position_code' => ['required', 'string', Rule::in(ClassroomPosition::values())],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}
