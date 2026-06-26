<?php

namespace Modules\LMS\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;

class LessonCompleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $classroom = $this->route('classroom');

        return $user instanceof User
            && $classroom instanceof Classroom
            && ClassroomMember::query()
                ->where('classroom_id', $classroom->id)
                ->where('user_id', $user->id)
                ->where('position_code', ClassroomPosition::Student)
                ->where('status', ClassroomMemberStatus::Active)
                ->exists();
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'time_spent_seconds' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
