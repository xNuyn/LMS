<?php

use Modules\Core\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/profile')
            ->missing('mustVerifyEmail')
            ->missing('status'));
});

test('profile information cannot be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response->assertForbidden();

    $user->refresh();

    expect($user->name)->not->toBe('Test User');
    expect($user->email)->not->toBe('test@example.com');
});

test('email verification status is unchanged when profile update is blocked', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response->assertForbidden();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user cannot delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response->assertForbidden();

    $this->assertAuthenticated();
    expect($user->fresh())->not->toBeNull();
});

test('delete account remains blocked when password is invalid', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response->assertForbidden();

    expect($user->fresh())->not->toBeNull();
});
