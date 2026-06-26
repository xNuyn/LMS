<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Models\User;

beforeEach(function (): void {
    Route::middleware('web')->get('/_testing/locale', function (Request $request) {
        return response()->json([
            'app_locale' => app()->getLocale(),
            'request_locale' => $request->getLocale(),
        ]);
    });
});

test('authenticated user preference wins over session cookie and browser locale', function () {
    $user = User::factory()->create([
        'preferred_locale' => 'ja',
    ]);

    $this
        ->actingAs($user)
        ->withSession(['locale' => 'vi'])
        ->withCookie('locale', 'en')
        ->withHeader('Accept-Language', 'vi-VN,vi;q=0.9,en;q=0.8')
        ->get('/_testing/locale')
        ->assertSuccessful()
        ->assertJson([
            'app_locale' => 'ja',
            'request_locale' => 'ja',
        ]);
});

test('session locale wins over cookie and browser locale for guests', function () {
    $this
        ->withSession(['locale' => 'vi'])
        ->withCookie('locale', 'ja')
        ->withHeader('Accept-Language', 'en-US,en;q=0.9')
        ->get('/_testing/locale')
        ->assertSuccessful()
        ->assertJson([
            'app_locale' => 'vi',
            'request_locale' => 'vi',
        ]);
});

test('cookie locale wins over browser locale for guests', function () {
    $this
        ->withUnencryptedCookie('locale', 'ja')
        ->withHeader('Accept-Language', 'vi-VN,vi;q=0.9,en;q=0.8')
        ->get('/_testing/locale')
        ->assertSuccessful()
        ->assertJson([
            'app_locale' => 'ja',
            'request_locale' => 'ja',
        ]);
});

test('browser accept language is used when no stored locale exists', function () {
    $this
        ->withHeader('Accept-Language', 'ja-JP,ja;q=0.9,en;q=0.8')
        ->get('/_testing/locale')
        ->assertSuccessful()
        ->assertJson([
            'app_locale' => 'ja',
            'request_locale' => 'ja',
        ]);
});

test('unsupported locales are ignored in favor of the app default locale', function () {
    config(['app.locale' => 'vi']);

    $this
        ->withSession(['locale' => 'fr'])
        ->withUnencryptedCookie('locale', '../../en')
        ->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')
        ->get('/_testing/locale')
        ->assertSuccessful()
        ->assertJson([
            'app_locale' => 'vi',
            'request_locale' => 'vi',
        ]);
});

test('fallback locale is used when every source is unsupported', function () {
    config(['app.locale' => 'fr']);

    $this
        ->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')
        ->get('/_testing/locale')
        ->assertSuccessful()
        ->assertJson([
            'app_locale' => 'en',
            'request_locale' => 'en',
        ]);
});

test('authenticated users can update the ui locale preference', function () {
    $user = User::factory()->create([
        'preferred_locale' => 'en',
    ]);

    $this
        ->actingAs($user)
        ->patch(route('locale.update'), ['locale' => 'vi'])
        ->assertRedirect()
        ->assertSessionHas('locale', 'vi');

    expect($user->refresh()->preferred_locale)->toBe('vi');

    $this
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'vi')
            ->where('translations.common.language.label', 'Ngôn ngữ'));
});
