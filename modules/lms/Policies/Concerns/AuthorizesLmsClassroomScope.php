<?php

namespace Modules\LMS\Policies\Concerns;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;

trait AuthorizesLmsClassroomScope
{
    use AuthorizesLmsCompanyScope;

    protected function isActiveClassroomMember(User $user, ?string $classroomId): bool
    {
        return $this->activeClassroomMember($user, $classroomId) !== null;
    }

    protected function isActiveMemberInLearnerVisibleClassroom(User $user, ?string $classroomId): bool
    {
        return $this->isLearnerVisibleClassroom($classroomId)
            && $this->isActiveClassroomMember($user, $classroomId);
    }

    protected function ownsLearnerVisibleClassroomScopedRecord(User $user, string $ownerId, ?string $classroomId): bool
    {
        return $user->id === $ownerId
            && ($classroomId === null || $this->isActiveMemberInLearnerVisibleClassroom($user, $classroomId));
    }

    protected function hasClassroomPosition(User $user, ?string $classroomId, ClassroomPosition ...$positions): bool
    {
        $member = $this->activeClassroomMember($user, $classroomId);

        if ($member === null) {
            return false;
        }

        return in_array($member->getAttribute('position_code'), $positions, true);
    }

    protected function canManageClassroom(User $user, mixed $companyId, Permission $permission): bool
    {
        return is_string($companyId)
            && $this->hasPermission($user, $permission)
            && ($user->company_id === $companyId || $this->sameCompanyIdOrSuperAdmin($user, $companyId));
    }

    protected function canTeachClassroom(User $user, ?string $classroomId): bool
    {
        return $this->hasClassroomPosition(
            $user,
            $classroomId,
            ClassroomPosition::Teacher,
            ClassroomPosition::AssistantTeacher,
            ClassroomPosition::Supervisor,
        );
    }

    protected function canOperateClassroom(User $user, ?string $classroomId): bool
    {
        return $this->hasClassroomPosition(
            $user,
            $classroomId,
            ClassroomPosition::Teacher,
            ClassroomPosition::AssistantTeacher,
        );
    }

    protected function canReviewClassroom(User $user, ?string $classroomId): bool
    {
        return $this->hasClassroomPosition(
            $user,
            $classroomId,
            ClassroomPosition::Teacher,
            ClassroomPosition::AssistantTeacher,
            ClassroomPosition::Supervisor,
        );
    }

    protected function ownsClassroomScopedRecord(User $user, string $ownerId, ?string $classroomId): bool
    {
        return $user->id === $ownerId
            && ($classroomId === null || $this->isActiveClassroomMember($user, $classroomId));
    }

    protected function isLearnerVisibleClassroom(?string $classroomId): bool
    {
        if ($classroomId === null) {
            return false;
        }

        return Classroom::query()
            ->whereKey($classroomId)
            ->where('status', ClassroomStatus::Active)
            ->where(function ($query): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->exists();
    }

    private function activeClassroomMember(User $user, ?string $classroomId): ?ClassroomMember
    {
        if ($classroomId === null) {
            return null;
        }

        return ClassroomMember::query()
            ->where('classroom_id', $classroomId)
            ->where('user_id', $user->id)
            ->where('status', ClassroomMemberStatus::Active)
            ->first();
    }
}
