<?php

namespace Modules\LMS\Http\Requests\ClassroomInvitations;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomInvitation;

class RevokeClassroomInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $invitation = $this->route('invitation');

        return $classroom instanceof Classroom
            && $invitation instanceof ClassroomInvitation
            && $invitation->classroom_id === $classroom->id
            && ($this->user()?->can('manage', $invitation) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
