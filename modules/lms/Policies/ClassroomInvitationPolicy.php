<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomInvitation;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class ClassroomInvitationPolicy
{
    use AuthorizesLmsClassroomScope;

    public function create(User $user, Classroom $classroom): bool
    {
        return $classroom->getAttribute('status') === ClassroomStatus::Active
            && $this->canManageClassroom($user, $classroom->company_id, Permission::LmsMemberManage);
    }

    public function manage(User $user, ClassroomInvitation $invitation): bool
    {
        return $this->canManageClassroom($user, $invitation->company_id, Permission::LmsMemberManage);
    }
}
