<?php

namespace Modules\LMS\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\ClassroomMember;

class FeedbackReadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $grade = $this->route('grade');

        return $user instanceof User
            && $grade instanceof AssignmentGrade
            && $grade->learner_id === $user->id
            && ClassroomMember::query()
                ->where('classroom_id', $grade->classroom_id)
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
        return [];
    }
}
