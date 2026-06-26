<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class ClassroomPolicy
{
    use AuthorizesLmsClassroomScope;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, Permission::LmsClassroomView);
    }

    public function view(User $user, Classroom $classroom): bool
    {
        return $this->canAccessCompanyModel($user, $classroom, Permission::LmsClassroomView)
            || $this->canTeachClassroom($user, $classroom->id)
            || (
                $classroom->getAttribute('status') === ClassroomStatus::Active
                && $this->isActiveClassroomMember($user, $classroom->id)
            );
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsClassroomCreate);
    }

    public function update(User $user, Classroom $classroom): bool
    {
        return $classroom->getAttribute('status') !== ClassroomStatus::Archived
            && $this->canAccessCompanyModel($user, $classroom, Permission::LmsClassroomUpdate);
    }

    public function archive(User $user, Classroom $classroom): bool
    {
        return $classroom->getAttribute('status') !== ClassroomStatus::Archived
            && $this->canAccessCompanyModel($user, $classroom, Permission::LmsClassroomArchive);
    }

    public function restore(User $user, Classroom $classroom): bool
    {
        return $classroom->getAttribute('status') === ClassroomStatus::Archived
            && $this->canAccessCompanyModel($user, $classroom, Permission::LmsClassroomArchive);
    }
}
