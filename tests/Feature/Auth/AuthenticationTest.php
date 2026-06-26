<?php

use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Models\User;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;

test('login screen can be rendered', function () {
    app()->setLocale('en');

    $response = $this->get(route('login'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('labels.title', 'Sign in to Learning Management System')
            ->where('labels.email', 'Email')
            ->where('labels.remember', 'Remember this device')
            ->where('canRegister', true)
            ->missing('labels.eyebrow'));
});

test('login screen labels are translated', function (string $locale, string $title, string $password, string $forgotPassword) {
    $response = $this
        ->withSession(['locale' => $locale])
        ->get(route('login'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('labels.title', $title)
            ->where('labels.password', $password)
            ->where('labels.forgotPassword', $forgotPassword));
})->with([
    'vi' => ['vi', 'Đăng nhập vào Learning Management System', 'Mật khẩu', 'Quên mật khẩu'],
    'en' => ['en', 'Sign in to Learning Management System', 'Password', 'Forgot password'],
    'ja' => ['ja', 'Learning Management System にサインイン', 'パスワード', 'パスワードを忘れた場合'],
]);

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard'));
});

test('manager login redirects to lms dashboard instead of core dashboard', function () {
    $user = assignAuthenticationTestRole(User::factory()->create(), Role::Manager);

    grantAuthenticationTestPermission($user, Permission::LmsDashboardView);

    $response = $this
        ->withSession(['url.intended' => route('dashboard')])
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('lms.dashboard', absolute: false));
});

test('operational login keeps intended lms routes', function () {
    $user = assignAuthenticationTestRole(User::factory()->create(), Role::Staff);

    grantAuthenticationTestPermission($user, Permission::LmsDashboardView);

    $response = $this
        ->withSession(['url.intended' => route('lms.courses.index')])
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('lms.courses.index'));
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    app()->setLocale('en');

    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('suspended users can not authenticate', function () {
    $user = User::factory()->create([
        'status' => UserStatus::Suspended,
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('invalid credential validation message is translated', function (string $locale, string $message) {
    $user = User::factory()->create();

    $response = $this
        ->withSession(['locale' => $locale])
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

    $response->assertSessionHasErrors(['email' => $message]);
    $this->assertGuest();
})->with([
    'vi' => ['vi', 'Thông tin đăng nhập không khớp với dữ liệu của chúng tôi.'],
    'en' => ['en', 'These credentials do not match our records.'],
    'ja' => ['ja', 'ログイン情報が登録内容と一致しません。'],
]);

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $this->assertGuest();
    $response->assertRedirect(route('home'));
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});

function assignAuthenticationTestRole(User $user, Role $role): User
{
    SpatieRole::findOrCreate($role->value);
    $user->assignRole($role->value);

    return $user;
}

function grantAuthenticationTestPermission(User $user, Permission $permission): User
{
    SpatiePermission::findOrCreate($permission->value);
    $user->givePermissionTo($permission->value);

    return $user;
}
