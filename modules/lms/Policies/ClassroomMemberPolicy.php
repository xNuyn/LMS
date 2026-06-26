<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class ClassroomMemberPolicy
{
    use AuthorizesLmsClassroomScope;

    public function create(User $user, Classroom $classroom): bool
    {
        return $this->canManageClassroom($user, $classroom->company_id, Permission::LmsMemberManage);
    }

    public function view(User $user, ClassroomMember $member): bool
    {
        return $user->id === $member->user_id
            || $this->canManageClassroom($user, $member->getAttribute('company_id'), Permission::LmsMemberManage)
            || $this->canTeachClassroom($user, $member->classroom_id);
    }

    public function manage(User $user, ClassroomMember $member): bool
    {
        return $this->canManageClassroom($user, $member->getAttribute('company_id'), Permission::LmsMemberManage);
    }
}
