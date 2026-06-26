<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class AssignmentGradePolicy
{
    use AuthorizesLmsClassroomScope;

    public function viewAnyForClassroom(User $user, Classroom $classroom): bool
    {
        return $this->canManageClassroom($user, $classroom->company_id, Permission::LmsGradeManage)
            || $this->canReviewClassroom($user, $classroom->id);
    }

    public function view(User $user, AssignmentGrade $grade): bool
    {
        return $this->ownsLearnerVisibleClassroomScopedRecord($user, $grade->learner_id, $grade->classroom_id)
            || $this->canAccessCompanyModel($user, $grade, Permission::LmsGradeManage)
            || $this->canReviewClassroom($user, $grade->classroom_id);
    }

    public function update(User $user, AssignmentGrade $grade): bool
    {
        return $this->canAccessCompanyModel($user, $grade, Permission::LmsGradeManage)
            || $this->canOperateClassroom($user, $grade->classroom_id);
    }

    public function returnFeedback(User $user, AssignmentGrade $grade): bool
    {
        return $this->update($user, $grade);
    }
}
