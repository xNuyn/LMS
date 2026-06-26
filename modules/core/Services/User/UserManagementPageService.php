<?php

namespace Modules\Core\Services\User;

use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\Core\Support\Users\AssignableGlobalRoles;
use Spatie\Permission\Models\Role as SpatieRole;

class UserManagementPageService
{
    public function __construct(
        private readonly AssignableGlobalRoles $assignableRoles,
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @param  array{q: string, status: string, role: string, locale: string}  $filters
     * @return array<string, mixed>
     */
    public function indexPage(User $actor, array $filters): array
    {
        $paginator = $this->filteredQuery($filters)
            ->with('roles:id,name')
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return [
            'users' => [
                'data' => $paginator->getCollection()
                    ->map(fn (User $user): array => $this->serializeUser($user, $actor))
                    ->values()
                    ->all(),
                'meta' => [
                    'currentPage' => $paginator->currentPage(),
                    'lastPage' => $paginator->lastPage(),
                    'perPage' => $paginator->perPage(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                    'total' => $paginator->total(),
                ],
                'links' => [
                    'previous' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
            'filters' => $filters,
            'options' => $this->options($actor),
            'stats' => $this->stats(),
            'can' => $this->pagePermissions($actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function createPage(User $actor): array
    {
        return [
            'defaults' => $this->defaults(),
            'options' => $this->options($actor),
            'can' => $this->pagePermissions($actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function showPage(User $actor, User $targetUser): array
    {
        $this->ensureSameCompany($targetUser);
        $targetUser->load('roles:id,name');

        return [
            'user' => $this->serializeUser($targetUser, $actor),
            'defaults' => $this->defaults(),
            'options' => $this->options($actor),
            'can' => [
                ...$this->pagePermissions($actor),
                'updateThisUser' => $actor->can('update', $targetUser),
                'assignRoleToThisUser' => $actor->can('assignRoles', $targetUser),
            ],
        ];
    }

    /**
     * @param  array{q: string, status: string, role: string, locale: string}  $filters
     * @return Builder<User>
     */
    private function filteredQuery(array $filters): Builder
    {
        return User::query()
            ->forCurrentCompany()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $query->where(function (Builder $query) use ($filters): void {
                    $query
                        ->where('name', 'like', "%{$filters['q']}%")
                        ->orWhere('email', 'like', "%{$filters['q']}%");
                });
            })
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['locale'] !== 'all', fn (Builder $query) => $query->where('preferred_locale', $filters['locale']))
            ->when($filters['role'] !== 'all', function (Builder $query) use ($filters): void {
                $query->whereHas('roles', fn (Builder $query) => $query->where('name', $filters['role']));
            });
    }

    /**
     * @return array{total: int, active: int, suspended: int, invited: int}
     */
    private function stats(): array
    {
        $query = User::query()->forCurrentCompany();

        return [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->where('status', UserStatus::Active->value)->count(),
            'suspended' => (clone $query)->where('status', UserStatus::Suspended->value)->count(),
            'invited' => (clone $query)->where('status', UserStatus::Invited->value)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'name' => '',
            'email' => '',
            'password' => '',
            'role' => Role::Staff->value,
            'status' => UserStatus::Active->value,
            'privacy_level' => '1',
            'preferred_locale' => app()->getLocale(),
            'preferred_answer_language' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(User $actor): array
    {
        $locales = collect((array) config('locales.supported', []))
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values();

        return [
            'statuses' => collect([
                UserStatus::Active,
                UserStatus::Invited,
                UserStatus::Suspended,
            ])->map(fn (UserStatus $status): array => [
                'value' => $status->value,
                'label' => __("core::admin/users.status.{$status->value}"),
            ])->values(),
            'roles' => collect($this->assignableRoles->forActor($actor))
                ->map(fn (Role $role): array => [
                    'value' => $role->value,
                    'label' => __("core::admin/users.roles.{$role->value}"),
                ])
                ->values(),
            'roleFilters' => collect(Role::cases())
                ->map(fn (Role $role): array => [
                    'value' => $role->value,
                    'label' => __("core::admin/users.roles.{$role->value}"),
                ])
                ->values(),
            'locales' => $locales,
            'answerLanguages' => [
                [
                    'value' => '',
                    'label' => __('core::admin/users.form.same_as_ui_language'),
                ],
                ...$locales->all(),
            ],
            'privacyLevels' => collect(range(1, 5))
                ->map(fn (int $level): array => [
                    'value' => (string) $level,
                    'label' => __('core::admin/users.privacy_level', ['level' => $level]),
                ])
                ->values(),
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function pagePermissions(User $actor): array
    {
        return [
            'viewUser' => $actor->can(Permission::UsersView->value),
            'createUser' => $actor->can(Permission::UsersCreate->value),
            'updateUser' => $actor->can(Permission::UsersUpdate->value),
            'assignRole' => $actor->can(Permission::UsersAssignRoles->value),
            'suspendUser' => $actor->can(Permission::UsersDeactivate->value),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUser(User $user, User $actor): array
    {
        $statusAttribute = $user->getAttribute('status');
        $status = $statusAttribute instanceof UserStatus ? $statusAttribute->value : (string) $statusAttribute;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'status' => $status,
            'privacyLevel' => $user->privacy_level,
            'preferredLocale' => $user->preferred_locale,
            'preferredAnswerLanguage' => $user->preferred_answer_language,
            'roles' => $this->serializeRoles($user->roles->all()),
            'lastLoginAt' => $this->dates->iso($user->last_login_at),
            'createdAt' => $this->dates->iso($user->created_at),
            'updatedAt' => $this->dates->iso($user->updated_at),
            'can' => [
                'view' => $actor->can('view', $user),
                'update' => $actor->can('update', $user),
                'assignRole' => $actor->can('assignRoles', $user),
                'suspend' => $actor->can('deactivate', $user),
            ],
        ];
    }

    /**
     * @param  array<int, mixed>  $roles
     * @return list<array{value: string, label: string}>
     */
    private function serializeRoles(array $roles): array
    {
        return array_values(collect($roles)
            ->filter(fn (mixed $role): bool => $role instanceof SpatieRole)
            ->map(fn (SpatieRole $role): array => [
                'value' => $role->name,
                'label' => (string) __("core::admin/users.roles.{$role->name}"),
            ])
            ->values()
            ->all());
    }

    private function ensureSameCompany(User $targetUser): void
    {
        abort_unless($targetUser->company_id === $this->companyContext->id(), 404);
    }
}
