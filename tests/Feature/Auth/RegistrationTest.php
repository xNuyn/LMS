<?php

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Role;
use Modules\Core\Models\User;

test('registration screen can be rendered', function () {
    app()->setLocale('en');

    $response = $this->get(route('register'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/register')
            ->where('labels.title', 'Create your account')
            ->where('labels.submit', 'Create account'));
});

test('users can register with the configured default role', function () {
    config(['auth.registration.default_role' => Role::Guest->value]);

    $response = $this->post(route('register.store'), [
        'name' => 'New Learner',
        'email' => 'new.learner@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::query()->where('email', 'new.learner@example.com')->firstOrFail();

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard'));

    expect($user->hasRole(Role::Guest->value))->toBeTrue();
});
