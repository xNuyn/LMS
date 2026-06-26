<?php

use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Models\User;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
});

test('two factor challenge redirects to login when not authenticated', function () {
    $response = $this->get(route('two-factor.login'));

    $response->assertRedirect(route('login'));
});

test('two factor challenge can be rendered', function () {
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/two-factor-challenge'),
        );
});

test('manager two factor challenge redirects to lms dashboard instead of core dashboard', function () {
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = assignTwoFactorChallengeTestRole(User::factory()->withTwoFactor()->create(), Role::Manager);

    grantTwoFactorChallengeTestPermission($user, Permission::LmsDashboardView);

    $this
        ->withSession(['url.intended' => route('dashboard')])
        ->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('two-factor.login'));

    $response = $this->post(route('two-factor.login'), [
        'recovery_code' => 'recovery-code-1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('lms.dashboard', absolute: false));
});

function assignTwoFactorChallengeTestRole(User $user, Role $role): User
{
    SpatieRole::findOrCreate($role->value);
    $user->assignRole($role->value);

    return $user;
}

function grantTwoFactorChallengeTestPermission(User $user, Permission $permission): User
{
    SpatiePermission::findOrCreate($permission->value);
    $user->givePermissionTo($permission->value);

    return $user;
}
