<?php

namespace Modules\LMS\Services\Classroom;

use BackedEnum;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ClassroomInvitationStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomInvitation;
use Modules\LMS\Models\ClassroomMember;

class ClassroomMemberPageService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function page(Classroom $classroom, User $actor): array
    {
        $this->ensureSameCompany($classroom);

        return [
            'classroom' => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'code' => $classroom->code,
                'status' => $this->enumValue($classroom->getAttribute('status')),
            ],
            'members' => $this->members($classroom),
            'invitations' => $this->invitations($classroom),
            'options' => [
                'positions' => $this->enumOptions(ClassroomPosition::cases()),
                'memberStatuses' => $this->enumOptions(ClassroomMemberStatus::cases()),
                'invitationStatuses' => $this->enumOptions(ClassroomInvitationStatus::cases()),
                'users' => $this->users($actor),
                'invitationDefaultExpirationDays' => $this->invitationDefaultExpirationDays(),
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function members(Classroom $classroom): array
    {
        $users = User::query()
            ->whereIn('id', ClassroomMember::query()
                ->where('classroom_id', $classroom->id)
                ->pluck('user_id'))
            ->get(['id', 'name', 'email'])
            ->keyBy('id');

        return ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->latest('updated_at')
            ->get()
            ->map(fn (ClassroomMember $member): array => [
                'id' => $member->id,
                'userId' => $member->user_id,
                'studentCode' => $member->student_code,
                'name' => $users->get($member->user_id)?->name,
                'email' => $users->get($member->user_id)?->email,
                'position' => $this->enumValue($member->getAttribute('position_code')),
                'status' => $this->enumValue($member->getAttribute('status')),
                'source' => $member->source,
                'joinedAt' => $this->dates->iso($member->joined_at),
                'leftAt' => $this->dates->iso($member->left_at),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function invitations(Classroom $classroom): array
    {
        return ClassroomInvitation::query()
            ->where('classroom_id', $classroom->id)
            ->latest('updated_at')
            ->get()
            ->map(fn (ClassroomInvitation $invitation): array => [
                'id' => $invitation->id,
                'email' => $invitation->email,
                'position' => $this->enumValue($invitation->getAttribute('position_code')),
                'status' => $this->enumValue($invitation->getAttribute('status')),
                'expiresAt' => $this->dates->iso($invitation->expires_at),
                'acceptedAt' => $this->dates->iso($invitation->accepted_at),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{id: string, name: string, email: string}>
     */
    private function users(User $actor): array
    {
        $users = User::query()
            ->where(fn ($query) => $query
                ->where('company_id', $this->companyContext->id())
                ->orWhereNull('company_id'))
            ->orderBy('name')
            ->limit(100)
            ->get(['id', 'name', 'email']);

        if (! $users->contains('id', $actor->id)) {
            $users->prepend($actor);
        }

        return $users
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<BackedEnum>  $cases
     * @return array<int, array{value: string|int, label: string}>
     */
    private function enumOptions(array $cases): array
    {
        return collect($cases)
            ->map(fn (BackedEnum $case): array => [
                'value' => $case->value,
                'label' => str((string) $case->value)->replace('_', ' ')->title()->toString(),
            ])
            ->values()
            ->all();
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private function invitationDefaultExpirationDays(): int
    {
        return max(1, (int) config('lms.invitations.default_expiration_days', 5));
    }

    private function ensureSameCompany(Classroom $classroom): void
    {
        abort_unless($classroom->company_id === $this->companyContext->id(), 404);
    }
}
