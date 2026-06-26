<?php

namespace Modules\Core\Services\User;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Core\Enums\Role;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Services\Audit\AuditLogger;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Users\AssignableGlobalRoles;

class UserManagementMutationService
{
    public function __construct(
        private readonly AssignableGlobalRoles $assignableRoles,
        private readonly AuditLogger $audit,
        private readonly CompanyContext $companyContext,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $actor, array $attributes, Role $role): User
    {
        $this->ensureRoleAssignable($actor, $role);

        return DB::transaction(function () use ($actor, $attributes, $role): User {
            $user = User::query()->create([
                'company_id' => $this->currentCompany()->id,
                'name' => (string) $attributes['name'],
                'email' => (string) $attributes['email'],
                'password' => Hash::make((string) $attributes['password']),
                'status' => (string) $attributes['status'],
                'privacy_level' => (int) $attributes['privacy_level'],
                'preferred_locale' => (string) $attributes['preferred_locale'],
                'preferred_answer_language' => $this->nullableString($attributes['preferred_answer_language'] ?? null),
                'timezone' => $actor->timezone,
            ]);

            $user->syncRoles([$role->value]);

            $this->audit->record('core', 'user.created', [
                'actor_id' => $actor->id,
                'company_id' => $user->company_id,
                'target_user_id' => $user->id,
                'role' => $role->value,
                'status' => $this->statusValue($user),
            ]);

            return $user->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $targetUser, User $actor, array $attributes, Role $role): User
    {
        $this->ensureSameCompany($targetUser);
        $this->ensureRoleAssignable($actor, $role);
        $this->ensureNotSelfSuspension($targetUser, $actor, (string) $attributes['status']);

        return DB::transaction(function () use ($targetUser, $actor, $attributes, $role): User {
            $updateAttributes = [
                'name' => (string) $attributes['name'],
                'email' => (string) $attributes['email'],
                'status' => (string) $attributes['status'],
                'privacy_level' => (int) $attributes['privacy_level'],
                'preferred_locale' => (string) $attributes['preferred_locale'],
                'preferred_answer_language' => $this->nullableString($attributes['preferred_answer_language'] ?? null),
            ];

            if (is_string($attributes['password'] ?? null) && $attributes['password'] !== '') {
                $updateAttributes['password'] = Hash::make($attributes['password']);
            }

            $targetUser->update($updateAttributes);
            $targetUser->syncRoles([$role->value]);

            $this->audit->record('core', 'user.updated', [
                'actor_id' => $actor->id,
                'company_id' => $targetUser->company_id,
                'target_user_id' => $targetUser->id,
                'role' => $role->value,
                'status' => $this->statusValue($targetUser),
            ]);

            return $targetUser->refresh();
        });
    }

    private function currentCompany(): Company
    {
        return $this->companyContext->require();
    }

    private function ensureRoleAssignable(User $actor, Role $role): void
    {
        if (! $this->assignableRoles->canAssign($actor, $role)) {
            throw ValidationException::withMessages([
                'role' => __('core::admin/users.validation.role_not_assignable'),
            ]);
        }
    }

    private function ensureSameCompany(User $targetUser): void
    {
        abort_unless($targetUser->company_id === $this->companyContext->id(), 404);
    }

    private function ensureNotSelfSuspension(User $targetUser, User $actor, string $status): void
    {
        if ($targetUser->id === $actor->id && $status === UserStatus::Suspended->value) {
            throw ValidationException::withMessages([
                'status' => __('core::admin/users.validation.self_suspend'),
            ]);
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return $value;
    }

    private function statusValue(User $user): string
    {
        $status = $user->getAttribute('status');

        return $status instanceof UserStatus ? $status->value : (string) $status;
    }
}
