<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\Progress;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class ProgressPolicy
{
    use AuthorizesLmsClassroomScope;

    public function view(User $user, Progress $progress): bool
    {
        return $this->ownsLearnerVisibleClassroomScopedRecord($user, $progress->user_id, $progress->classroom_id)
            || $this->canAccessCompanyModel($user, $progress, Permission::LmsReportTeacherView);
    }
}
