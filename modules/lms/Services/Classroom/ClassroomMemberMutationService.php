<?php

namespace Modules\LMS\Services\Classroom;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;

class ClassroomMemberMutationService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function addExistingUser(Classroom $classroom, User $actor, string $userId, string $positionCode): ClassroomMember
    {
        $this->ensureSameCompany($classroom);

        return DB::transaction(function () use ($actor, $classroom, $positionCode, $userId): ClassroomMember {
            $this->ensureNoActiveMember($classroom->id, $userId);

            return ClassroomMember::query()->create([
                'company_id' => $classroom->company_id,
                'classroom_id' => $classroom->id,
                'user_id' => $userId,
                'student_code' => $this->studentCodeForPosition($positionCode),
                'position_code' => $positionCode,
                'status' => ClassroomMemberStatus::Active,
                'source' => 'manual',
                'invited_by' => $actor->id,
                'joined_at' => now(),
            ]);
        }, 3);
    }

    public function updatePosition(Classroom $classroom, ClassroomMember $member, string $positionCode): ClassroomMember
    {
        $this->ensureClassroomMember($classroom, $member);

        $attributes = ['position_code' => $positionCode];

        if ($positionCode === ClassroomPosition::Student->value && ! $this->hasStudentCode($member)) {
            $attributes['student_code'] = $this->nextStudentCode($member->id);
        }

        if ($positionCode !== ClassroomPosition::Student->value) {
            $attributes['student_code'] = null;
        }

        $member->update($attributes);

        return $member->refresh();
    }

    public function suspend(Classroom $classroom, ClassroomMember $member): ClassroomMember
    {
        $this->ensureClassroomMember($classroom, $member);
        $this->ensureStatus($member, ClassroomMemberStatus::Active, 'Only active members can be suspended.');

        $member->update(['status' => ClassroomMemberStatus::Suspended]);

        return $member->refresh();
    }

    public function reactivate(Classroom $classroom, ClassroomMember $member): ClassroomMember
    {
        $this->ensureClassroomMember($classroom, $member);
        $this->ensureStatus($member, ClassroomMemberStatus::Suspended, 'Only suspended members can be reactivated.');
        $this->ensureNoActiveMember($classroom->id, $member->user_id, $member->id);

        $attributes = [
            'status' => ClassroomMemberStatus::Active,
            'joined_at' => $member->joined_at ?? now(),
            'left_at' => null,
        ];

        if ($member->getAttribute('position_code') === ClassroomPosition::Student && ! $this->hasStudentCode($member)) {
            $attributes['student_code'] = $this->nextStudentCode($member->id);
        }

        $member->update($attributes);

        return $member->refresh();
    }

    public function remove(Classroom $classroom, ClassroomMember $member): ClassroomMember
    {
        $this->ensureClassroomMember($classroom, $member);

        $member->update([
            'status' => ClassroomMemberStatus::Removed,
            'left_at' => now(),
        ]);

        return $member->refresh();
    }

    private function ensureClassroomMember(Classroom $classroom, ClassroomMember $member): void
    {
        $this->ensureSameCompany($classroom);

        abort_unless(
            $member->classroom_id === $classroom->id && $member->company_id === $classroom->company_id,
            404,
        );
    }

    private function ensureSameCompany(Classroom $classroom): void
    {
        abort_unless($classroom->company_id === $this->companyContext->id(), 404);
    }

    private function ensureNoActiveMember(string $classroomId, string $userId, ?string $exceptMemberId = null): void
    {
        $exists = ClassroomMember::query()
            ->where('classroom_id', $classroomId)
            ->where('user_id', $userId)
            ->where('status', ClassroomMemberStatus::Active)
            ->when($exceptMemberId !== null, fn ($query) => $query->whereKeyNot($exceptMemberId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'user_id' => 'This user is already an active classroom member.',
            ]);
        }
    }

    private function ensureStatus(ClassroomMember $member, ClassroomMemberStatus $status, string $message): void
    {
        if ($member->getAttribute('status') !== $status) {
            throw ValidationException::withMessages([
                'status' => $message,
            ]);
        }
    }

    private function studentCodeForPosition(string $positionCode): ?string
    {
        if ($positionCode !== ClassroomPosition::Student->value) {
            return null;
        }

        return $this->nextStudentCode();
    }

    private function nextStudentCode(?string $exceptMemberId = null): string
    {
        $existingCodes = ClassroomMember::query()
            ->whereNotNull('student_code')
            ->when($exceptMemberId !== null, fn ($query) => $query->whereKeyNot($exceptMemberId))
            ->pluck('student_code')
            ->filter(fn (mixed $code): bool => is_string($code) && trim($code) !== '')
            ->values()
            ->all();

        for ($number = 1; ; $number++) {
            // TODO: Replace this simple sequential code with the advanced student-code generator.
            $studentCode = 'STU-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);

            if (! in_array($studentCode, $existingCodes, true)) {
                return $studentCode;
            }
        }
    }

    private function hasStudentCode(ClassroomMember $member): bool
    {
        return is_string($member->student_code) && trim($member->student_code) !== '';
    }
}
