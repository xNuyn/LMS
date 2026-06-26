<?php

namespace Modules\LMS\Services\Classroom;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\Core\Services\Audit\AuditLogger;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ClassroomInvitationStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Mail\ClassroomInvitationMail;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomInvitation;
use Modules\LMS\Models\ClassroomMember;

class ClassroomInvitationService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CompanyContext $companyContext,
    ) {}

    /**
     * @return array{invitation: ClassroomInvitation, token: string}
     */
    public function create(Classroom $classroom, User $actor, string $email, string $positionCode, ?string $expiresAt = null): array
    {
        $this->ensureSameCompany($classroom);
        $this->ensureClassroomAcceptsLearners($classroom);

        $created = DB::transaction(function () use ($actor, $classroom, $email, $expiresAt, $positionCode): array {
            $normalizedEmail = str($email)->lower()->toString();
            $this->ensureNoPendingInvitation($classroom->id, $normalizedEmail);

            $token = Str::random(64);
            $invitation = ClassroomInvitation::query()->create([
                'company_id' => $classroom->company_id,
                'classroom_id' => $classroom->id,
                'email' => $normalizedEmail,
                'token_hash' => $this->hashToken($token),
                'position_code' => $positionCode,
                'status' => ClassroomInvitationStatus::Pending,
                'expires_at' => $expiresAt ?? now()->addDays($this->defaultExpirationDays()),
                'created_by' => $actor->id,
            ]);

            $this->audit->record('lms', 'classroom.invitation.created', [
                'actor_id' => $actor->id,
                'company_id' => $classroom->company_id,
                'classroom_id' => $classroom->id,
                'classroom_invitation_id' => $invitation->id,
                'email' => $invitation->email,
                'position_code' => $this->enumValue($invitation->getAttribute('position_code')),
                'expires_at' => $this->dateTimeValue($invitation->getAttribute('expires_at')),
            ]);

            return ['invitation' => $invitation, 'token' => $token];
        }, 3);

        $this->queueInvitationMail($created['invitation'], $created['token']);

        return $created;
    }

    /**
     * @param  list<string>  $emails
     * @return list<array{invitation: ClassroomInvitation, token: string}>
     */
    public function createMany(Classroom $classroom, User $actor, array $emails, string $positionCode, ?string $expiresAt = null): array
    {
        $created = [];

        foreach ($emails as $email) {
            $created[] = $this->create($classroom, $actor, $email, $positionCode, $expiresAt);
        }

        return $created;
    }

    public function revoke(Classroom $classroom, ClassroomInvitation $invitation, ?User $actor = null): ClassroomInvitation
    {
        $this->ensureClassroomInvitation($classroom, $invitation);

        if ($invitation->getAttribute('status') !== ClassroomInvitationStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => 'Only pending invitations can be revoked.',
            ]);
        }

        $invitation->update(['status' => ClassroomInvitationStatus::Revoked]);
        $invitation = $invitation->refresh();

        $this->audit->record('lms', 'classroom.invitation.revoked', [
            'actor_id' => $actor?->id,
            'company_id' => $invitation->company_id,
            'classroom_id' => $invitation->classroom_id,
            'classroom_invitation_id' => $invitation->id,
            'email' => $invitation->email,
        ]);

        return $invitation;
    }

    public function invitationForToken(string $token): ?ClassroomInvitation
    {
        $invitation = ClassroomInvitation::query()
            ->where('token_hash', $this->hashToken($token))
            ->first();

        if ($invitation instanceof ClassroomInvitation) {
            $this->expireIfNeeded($invitation);
        }

        return $invitation?->refresh();
    }

    public function accept(string $token, User $user): ClassroomInvitation
    {
        $invitation = $this->invitationForToken($token);

        if (! $invitation instanceof ClassroomInvitation) {
            throw ValidationException::withMessages([
                'token' => 'Invitation token is invalid.',
            ]);
        }

        if ($invitation->getAttribute('status') !== ClassroomInvitationStatus::Pending) {
            throw ValidationException::withMessages([
                'token' => 'Invitation is no longer pending.',
            ]);
        }

        if (str($user->email)->lower()->toString() !== str($invitation->email)->lower()->toString()) {
            throw ValidationException::withMessages([
                'email' => 'Sign in with the email address that received this invitation.',
            ]);
        }

        $classroom = Classroom::query()->find($invitation->classroom_id);
        if (! $classroom instanceof Classroom) {
            throw ValidationException::withMessages([
                'classroom' => 'Classroom is no longer available.',
            ]);
        }

        $this->ensureClassroomAcceptsLearners($classroom);

        return DB::transaction(function () use ($invitation, $user): ClassroomInvitation {
            $activeMember = ClassroomMember::query()
                ->where('classroom_id', $invitation->classroom_id)
                ->where('user_id', $user->id)
                ->where('status', ClassroomMemberStatus::Active)
                ->first();

            if (! $activeMember instanceof ClassroomMember) {
                ClassroomMember::query()->create([
                    'company_id' => $invitation->company_id,
                    'classroom_id' => $invitation->classroom_id,
                    'user_id' => $user->id,
                    'position_code' => $invitation->position_code,
                    'status' => ClassroomMemberStatus::Active,
                    'source' => 'invitation',
                    'invited_by' => $invitation->created_by,
                    'joined_at' => now(),
                ]);
            }

            $invitation->update([
                'status' => ClassroomInvitationStatus::Accepted,
                'accepted_by' => $user->id,
                'accepted_at' => now(),
            ]);

            $invitation = $invitation->refresh();

            $this->audit->record('lms', 'classroom.invitation.accepted', [
                'actor_id' => $user->id,
                'company_id' => $invitation->company_id,
                'classroom_id' => $invitation->classroom_id,
                'classroom_invitation_id' => $invitation->id,
                'email' => $invitation->email,
            ]);

            return $invitation;
        }, 3);
    }

    public function tokenState(?ClassroomInvitation $invitation): string
    {
        if (! $invitation instanceof ClassroomInvitation) {
            return 'invalid';
        }

        return (string) $invitation->getAttribute('status')->value;
    }

    public function canAccept(?ClassroomInvitation $invitation): bool
    {
        if (
            ! $invitation instanceof ClassroomInvitation
            || $invitation->getAttribute('status') !== ClassroomInvitationStatus::Pending
        ) {
            return false;
        }

        $classroom = Classroom::query()->find($invitation->classroom_id);

        return $classroom instanceof Classroom
            && $classroom->getAttribute('status') === ClassroomStatus::Active;
    }

    /**
     * @return array<string, string|null>|null
     */
    public function invitationContext(?ClassroomInvitation $invitation, DateFormatter $dates): ?array
    {
        if (! $invitation instanceof ClassroomInvitation) {
            return null;
        }

        $classroom = Classroom::query()->find($invitation->classroom_id);

        return [
            'email' => $invitation->email,
            'classroomName' => $classroom instanceof Classroom ? $classroom->name : null,
            'classroomCode' => $classroom instanceof Classroom ? $classroom->code : null,
            'classroomStatus' => $classroom instanceof Classroom ? (string) $classroom->getAttribute('status')->value : null,
            'position' => (string) $invitation->getAttribute('position_code')->value,
            'expiresAt' => $dates->iso($invitation->expires_at),
        ];
    }

    public function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    private function queueInvitationMail(ClassroomInvitation $invitation, string $token): void
    {
        $classroom = Classroom::query()->findOrFail($invitation->classroom_id);
        $positionCode = $this->enumValue($invitation->getAttribute('position_code'));

        Mail::to((string) $invitation->email)->queue(new ClassroomInvitationMail(
            classroomName: (string) $classroom->name,
            classroomCode: (string) $classroom->code,
            position: __("lms::classrooms/show.positions.{$positionCode}"),
            expiresAt: $this->dateTimeValue($invitation->getAttribute('expires_at')) ?? '',
            invitationUrl: route('lms.invitations.show', $token),
        ));
    }

    private function defaultExpirationDays(): int
    {
        return max(1, (int) config('lms.invitations.default_expiration_days', 5));
    }

    private function ensureSameCompany(Classroom $classroom): void
    {
        abort_unless($classroom->company_id === $this->companyContext->id(), 404);
    }

    private function ensureClassroomInvitation(Classroom $classroom, ClassroomInvitation $invitation): void
    {
        $this->ensureSameCompany($classroom);

        abort_unless(
            $invitation->classroom_id === $classroom->id && $invitation->company_id === $classroom->company_id,
            404,
        );
    }

    private function ensureClassroomAcceptsLearners(Classroom $classroom): void
    {
        if ($classroom->getAttribute('status') === ClassroomStatus::Active) {
            return;
        }

        throw ValidationException::withMessages([
            'classroom' => 'Activate the classroom before inviting or admitting learners.',
        ]);
    }

    private function ensureNoPendingInvitation(string $classroomId, string $email): void
    {
        $exists = ClassroomInvitation::query()
            ->where('classroom_id', $classroomId)
            ->whereRaw('lower(email) = ?', [$email])
            ->where('status', ClassroomInvitationStatus::Pending)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'email' => 'This email already has a pending classroom invitation.',
            ]);
        }
    }

    private function expireIfNeeded(ClassroomInvitation $invitation): void
    {
        $expiresAt = CarbonImmutable::parse((string) $invitation->getAttribute('expires_at'));

        if (
            $invitation->getAttribute('status') === ClassroomInvitationStatus::Pending
            && $expiresAt->isPast()
        ) {
            $invitation->update(['status' => ClassroomInvitationStatus::Expired]);
        }
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof \BackedEnum ? $value->value : $value;
    }

    private function dateTimeValue(mixed $value): ?string
    {
        return $value instanceof \DateTimeInterface ? $value->format(DATE_ATOM) : null;
    }
}
