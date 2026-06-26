<?php

namespace Modules\LMS\Policies;

use Modules\Core\Models\User;
use Modules\LMS\Models\QuizAttemptAnswer;

class QuizAttemptAnswerPolicy
{
    public function view(User $user, QuizAttemptAnswer $answer): bool
    {
        return $user->can('view', $answer->attempt);
    }

    public function update(User $user, QuizAttemptAnswer $answer): bool
    {
        return $user->can('update', $answer->attempt);
    }
}
