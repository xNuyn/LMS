<?php

use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Models\User;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;

test('guests are redirected to the login page', function () {
    $user = User::factory()->create();

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response->assertOk();
});

test('manager and staff cannot visit core management routes', function (Role $role) {
    $user = assignDashboardTestRole(User::factory()->create(), $role);

    grantDashboardTestPermission($user, Permission::LmsDashboardView);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('modules.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.users.index'))
        ->assertForbidden();
})->with([
    'manager' => [Role::Manager],
    'staff' => [Role::Staff],
]);

test('manager can visit lms dashboard when the lms permission is assigned', function () {
    $user = assignDashboardTestRole(User::factory()->create(), Role::Manager);

    grantDashboardTestPermission($user, Permission::LmsDashboardView);

    $this->actingAs($user)
        ->get(route('lms.dashboard'))
        ->assertOk();
});

test('staff cannot visit lms dashboard without the lms permission', function () {
    $user = assignDashboardTestRole(User::factory()->create(), Role::Staff);

    $this->actingAs($user)
        ->get(route('lms.dashboard'))
        ->assertForbidden();
});

function assignDashboardTestRole(User $user, Role $role): User
{
    SpatieRole::findOrCreate($role->value);
    $user->assignRole($role->value);

    return $user;
}

function grantDashboardTestPermission(User $user, Permission $permission): User
{
    SpatiePermission::findOrCreate($permission->value);
    $user->givePermissionTo($permission->value);

    return $user;
}
