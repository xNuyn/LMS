<?php

namespace Modules\LMS\Policies;

use Modules\Core\Models\User;
use Modules\LMS\Models\Enrollment;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class EnrollmentPolicy
{
    use AuthorizesLmsClassroomScope;

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $user->id === $enrollment->user_id
            && ($enrollment->classroom_id === null || $this->isActiveMemberInLearnerVisibleClassroom($user, $enrollment->classroom_id));
    }
}
