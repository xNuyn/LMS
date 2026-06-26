<?php

namespace Modules\LMS\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;

class ShowStudentAssignmentQuizAttemptRequest extends FormRequest
{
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
        return [];
    }
}
