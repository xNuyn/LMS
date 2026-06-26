<?php

use Illuminate\Support\Facades\Schema;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Models\User;

test('users table has profile status and language preference fields', function () {
    expect(Schema::hasColumns('users', [
        'avatar_path',
        'status',
        'privacy_level',
        'preferred_locale',
        'preferred_answer_language',
        'last_login_at',
    ]))->toBeTrue();
});

test('user model exposes profile defaults and language fallback', function () {
    $user = User::factory()->create();

    expect($user->avatar_path)->toBeNull()
        ->and($user->status)->toBe(UserStatus::Active)
        ->and($user->privacy_level)->toBe(1)
        ->and($user->preferred_locale)->toBe('en')
        ->and($user->preferred_answer_language)->toBeNull()
        ->and($user->preferredAnswerLanguage())->toBe('en');
});

test('ai answer language preference is stored separately from ui locale', function () {
    $user = User::factory()->create([
        'preferred_locale' => 'vi',
        'preferred_answer_language' => 'ja',
    ]);

    expect($user->refresh()->preferred_locale)->toBe('vi')
        ->and($user->preferred_answer_language)->toBe('ja')
        ->and($user->preferredAnswerLanguage())->toBe('ja');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'preferred_locale' => 'vi',
        'preferred_answer_language' => 'ja',
    ]);
});

test('active scope returns only active users', function () {
    $activeUser = User::factory()->create();
    $suspendedUser = User::factory()->create([
        'status' => UserStatus::Suspended,
    ]);

    $activeUserIds = User::active()->pluck('id')->all();

    expect($activeUserIds)->toContain($activeUser->id)
        ->and($activeUserIds)->not->toContain($suspendedUser->id);
});
