<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class ClassroomAssignmentPolicy
{
    use AuthorizesLmsClassroomScope;

    public function view(User $user, ClassroomAssignment $assignment): bool
    {
        return $this->isActiveMemberInLearnerVisibleClassroom($user, $assignment->classroom_id)
            || $this->canAccessCompanyModel($user, $assignment, Permission::LmsAssignmentManage)
            || $this->canAccessCompanyModel($user, $assignment, Permission::LmsGradeManage);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsAssignmentManage);
    }

    public function createForClassroom(User $user, Classroom $classroom): bool
    {
        return $this->canManageClassroom($user, $classroom->company_id, Permission::LmsAssignmentManage)
            || $this->canOperateClassroom($user, $classroom->id);
    }

    public function update(User $user, ClassroomAssignment $assignment): bool
    {
        return $assignment->getAttribute('status') === AssignmentStatus::Draft
            && (
                $this->canAccessCompanyModel($user, $assignment, Permission::LmsAssignmentManage)
                || $this->canOperateClassroom($user, $assignment->classroom_id)
            );
    }

    public function publish(User $user, ClassroomAssignment $assignment): bool
    {
        return $assignment->getAttribute('status') === AssignmentStatus::Draft
            && (
                $this->canAccessCompanyModel($user, $assignment, Permission::LmsAssignmentManage)
                || $this->canOperateClassroom($user, $assignment->classroom_id)
            );
    }

    public function close(User $user, ClassroomAssignment $assignment): bool
    {
        return $assignment->getAttribute('status') === AssignmentStatus::Published
            && (
                $this->canAccessCompanyModel($user, $assignment, Permission::LmsAssignmentManage)
                || $this->canOperateClassroom($user, $assignment->classroom_id)
            );
    }

    public function reopen(User $user, ClassroomAssignment $assignment): bool
    {
        return $assignment->getAttribute('status') === AssignmentStatus::Closed
            && (
                $this->canAccessCompanyModel($user, $assignment, Permission::LmsAssignmentManage)
                || $this->canOperateClassroom($user, $assignment->classroom_id)
            );
    }

    public function archive(User $user, ClassroomAssignment $assignment): bool
    {
        return $assignment->getAttribute('status') !== AssignmentStatus::Archived
            && (
                $this->canAccessCompanyModel($user, $assignment, Permission::LmsAssignmentManage)
                || $this->canOperateClassroom($user, $assignment->classroom_id)
            );
    }
}
