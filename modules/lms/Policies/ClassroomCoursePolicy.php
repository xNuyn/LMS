<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class ClassroomCoursePolicy
{
    use AuthorizesLmsClassroomScope;

    public function create(User $user, Classroom $classroom): bool
    {
        return $this->canManageClassroom($user, $classroom->company_id, Permission::LmsClassroomUpdate);
    }

    public function view(User $user, ClassroomCourse $classroomCourse): bool
    {
        return $this->isActiveMemberInLearnerVisibleClassroom($user, $classroomCourse->classroom_id)
            || $this->canAccessCompanyModel($user, $classroomCourse, Permission::LmsClassroomView);
    }

    public function update(User $user, ClassroomCourse $classroomCourse): bool
    {
        return $this->canAccessCompanyModel($user, $classroomCourse, Permission::LmsClassroomUpdate);
    }
}
