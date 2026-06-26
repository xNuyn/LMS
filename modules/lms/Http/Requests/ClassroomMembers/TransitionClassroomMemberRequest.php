<?php

namespace Modules\LMS\Http\Requests\ClassroomMembers;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;

class TransitionClassroomMemberRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
