<?php

namespace Modules\LMS\Http\Requests\ClassroomMembers;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;

class UpdateClassroomMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $member = $this->route('member');

        return $classroom instanceof Classroom
            && $member instanceof ClassroomMember
            && $member->classroom_id === $classroom->id
            && ($this->user()?->can('manage', $member) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'position_code' => ['required', 'string', Rule::in(ClassroomPosition::values())],
        ];
    }
}
