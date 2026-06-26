<?php

namespace Modules\LMS\Policies;

use Modules\Core\Models\User;
use Modules\LMS\Models\Bookmark;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class BookmarkPolicy
{
    use AuthorizesLmsClassroomScope;

    public function view(User $user, Bookmark $bookmark): bool
    {
        return $this->ownsLearnerVisibleClassroomScopedRecord($user, $bookmark->user_id, $bookmark->classroom_id);
    }

    public function update(User $user, Bookmark $bookmark): bool
    {
        return $this->view($user, $bookmark);
    }
}
