<?php

namespace Modules\LMS\Policies;

use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class QuizAttemptPolicy
{
    use AuthorizesLmsClassroomScope;

    public function view(User $user, QuizAttempt $attempt): bool
    {
        return $this->ownsLearnerAttempt($user, $attempt);
    }

    public function update(User $user, QuizAttempt $attempt): bool
    {
        return $this->ownsLearnerAttempt($user, $attempt);
    }

    public function submit(User $user, QuizAttempt $attempt): bool
    {
        return $this->ownsLearnerAttempt($user, $attempt);
    }

    private function ownsLearnerAttempt(User $user, QuizAttempt $attempt): bool
    {
        if ($user->id !== $attempt->learner_id) {
            return false;
        }

        if ($attempt->classroom_id === null) {
            return true;
        }

        return $this->isLearnerVisibleClassroom($attempt->classroom_id)
            && $this->hasClassroomPosition($user, $attempt->classroom_id, ClassroomPosition::Student);
    }
}
