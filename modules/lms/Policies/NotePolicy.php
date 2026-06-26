<?php

namespace Modules\LMS\Policies;

use Modules\Core\Models\User;
use Modules\LMS\Models\Note;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class NotePolicy
{
    use AuthorizesLmsClassroomScope;

    public function view(User $user, Note $note): bool
    {
        return $this->ownsLearnerVisibleClassroomScopedRecord($user, $note->user_id, $note->classroom_id);
    }

    public function update(User $user, Note $note): bool
    {
        return $this->view($user, $note);
    }

    public function delete(User $user, Note $note): bool
    {
        return $this->view($user, $note);
    }
}
