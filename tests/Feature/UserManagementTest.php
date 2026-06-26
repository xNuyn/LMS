<?php

use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;

function grantUserManagementPermissions(User $user, Permission ...$permissions): User
{
    foreach ($permissions as $permission) {
        SpatiePermission::findOrCreate($permission->value);
    }

    $user->givePermissionTo(array_map(
        static fn (Permission $permission): string => $permission->value,
        $permissions,
    ));

    return $user;
}

function companyAdminForUsers(Company $company): User
{
    $user = grantUserManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::UsersView,
        Permission::UsersCreate,
        Permission::UsersUpdate,
        Permission::UsersDeactivate,
        Permission::UsersAssignRoles,
    );

    SpatieRole::findOrCreate(Role::CompanyAdmin->value);
    $user->assignRole(Role::CompanyAdmin->value);

    return $user;
}

test('user management page requires user view permission', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

test('user management list renders company scoped users with filters and roles', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $actor = companyAdminForUsers($company);
    $staffRole = SpatieRole::findOrCreate(Role::Staff->value);

    $visibleUser = User::factory()->for($company)->create([
        'name' => 'Visible Staff',
        'email' => 'visible.staff@example.test',
        'status' => UserStatus::Active,
        'preferred_locale' => 'vi',
    ]);
    $visibleUser->assignRole($staffRole);

    User::factory()->for($company)->create([
        'name' => 'Suspended User',
        'status' => UserStatus::Suspended,
        'preferred_locale' => 'ja',
    ]);
    User::factory()->for($otherCompany)->create([
        'name' => 'Other Company User',
    ]);

    $this->actingAs($actor)
        ->get(route('admin.users.index', [
            'q' => 'visible',
            'status' => UserStatus::Active->value,
            'role' => Role::Staff->value,
            'locale' => 'vi',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index', false)
            ->where('translationNamespace', 'core.admin.users')
            ->where('translations.core.admin.users.page.title', 'User management')
            ->has('users.data', 1)
            ->where('users.data.0.email', 'visible.staff@example.test')
            ->where('users.data.0.roles.0.value', Role::Staff->value)
            ->where('filters.q', 'visible')
            ->where('filters.status', UserStatus::Active->value)
            ->where('filters.role', Role::Staff->value)
            ->where('filters.locale', 'vi')
            ->where('can.createUser', true));
});

test('company admin can create a company scoped user with assignable role', function () {
    $company = Company::factory()->create();
    $actor = companyAdminForUsers($company);
    SpatieRole::findOrCreate(Role::Staff->value);

    $this->actingAs($actor)
        ->post(route('admin.users.store'), [
            'name' => 'New Staff',
            'email' => 'new.staff@example.test',
            'password' => 'Password123!',
            'role' => Role::Staff->value,
            'status' => UserStatus::Active->value,
            'privacy_level' => 2,
            'preferred_locale' => 'en',
            'preferred_answer_language' => 'vi',
        ])
        ->assertRedirect();

    $createdUser = User::query()->where('email', 'new.staff@example.test')->first();

    expect($createdUser)->not->toBeNull()
        ->and($createdUser?->company_id)->toBe($company->id)
        ->and(Hash::check('Password123!', (string) $createdUser?->password))->toBeTrue()
        ->and($createdUser?->hasRole(Role::Staff->value))->toBeTrue();
});

test('company admin cannot assign privileged system roles', function () {
    $company = Company::factory()->create();
    $actor = companyAdminForUsers($company);
    SpatieRole::findOrCreate(Role::SuperAdmin->value);

    $this->actingAs($actor)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'name' => 'Invalid Admin',
            'email' => 'invalid.admin@example.test',
            'password' => 'Password123!',
            'role' => Role::SuperAdmin->value,
            'status' => UserStatus::Active->value,
            'privacy_level' => 2,
            'preferred_locale' => 'en',
            'preferred_answer_language' => null,
        ])
        ->assertRedirect(route('admin.users.create'))
        ->assertSessionHasErrors('role');
});

test('authorized admin can update user status and global role', function () {
    $company = Company::factory()->create();
    $actor = companyAdminForUsers($company);
    SpatieRole::findOrCreate(Role::Manager->value);
    $targetUser = User::factory()->for($company)->create([
        'status' => UserStatus::Active,
    ]);

    $this->actingAs($actor)
        ->patch(route('admin.users.update', $targetUser), [
            'name' => 'Updated Manager',
            'email' => 'updated.manager@example.test',
            'password' => '',
            'role' => Role::Manager->value,
            'status' => UserStatus::Suspended->value,
            'privacy_level' => 3,
            'preferred_locale' => 'ja',
            'preferred_answer_language' => '',
        ])
        ->assertRedirect(route('admin.users.show', $targetUser));

    $targetUser->refresh();

    expect($targetUser->name)->toBe('Updated Manager')
        ->and($targetUser->status)->toBe(UserStatus::Suspended)
        ->and($targetUser->preferred_locale)->toBe('ja')
        ->and($targetUser->preferred_answer_language)->toBeNull()
        ->and($targetUser->hasRole(Role::Manager->value))->toBeTrue();
});

test('admin cannot suspend themselves from user management', function () {
    $company = Company::factory()->create();
    $actor = grantUserManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::UsersView,
        Permission::UsersUpdate,
        Permission::UsersDeactivate,
        Permission::UsersAssignRoles,
    );
    SpatieRole::findOrCreate(Role::SuperAdmin->value);
    $actor->assignRole(Role::SuperAdmin->value);

    $this->actingAs($actor)
        ->from(route('admin.users.show', $actor))
        ->patch(route('admin.users.update', $actor), [
            'name' => $actor->name,
            'email' => $actor->email,
            'password' => '',
            'role' => Role::SuperAdmin->value,
            'status' => UserStatus::Suspended->value,
            'privacy_level' => 1,
            'preferred_locale' => 'en',
            'preferred_answer_language' => '',
        ])
        ->assertRedirect(route('admin.users.show', $actor))
        ->assertSessionHasErrors('status');
});
