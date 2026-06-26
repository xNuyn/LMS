<?php

namespace Modules\LMS\Http\Requests\ClassroomMembers;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;

class IndexClassroomMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom
            && ($this->user()?->can('create', [ClassroomMember::class, $classroom]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
