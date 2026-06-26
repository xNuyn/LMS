<?php

namespace Modules\LMS\Policies;

use Modules\Core\Models\User;
use Modules\LMS\Models\LessonAttempt;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class LessonAttemptPolicy
{
    use AuthorizesLmsClassroomScope;

    public function view(User $user, LessonAttempt $attempt): bool
    {
        return $user->id === $attempt->user_id
            && ($attempt->classroom_id === null || $this->isActiveMemberInLearnerVisibleClassroom($user, $attempt->classroom_id));
    }

    public function update(User $user, LessonAttempt $attempt): bool
    {
        return $this->view($user, $attempt);
    }
}
