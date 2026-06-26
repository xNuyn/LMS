<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Spatie\Permission\Models\Permission as SpatiePermission;

test('module translation namespaces resolve through laravel', function () {
    app()->setLocale('en');

    expect(__('core::dashboard.title'))->toBe('Dashboard')
        ->and(__('core::settings.profile.title'))->toBe('Profile')
        ->and(__('core::sample.title'))->toBe('Sample CRUD')
        ->and(__('core::error.statuses.404.title'))->toBe('Page not found')
        ->and(__('core::user.title'))->toBe('Users')
        ->and(__('core::settings.title'))->toBe('Settings');
});

test('inertia shares locale supported locales and translations', function () {
    $response = $this
        ->withSession(['locale' => 'ja'])
        ->get(route('login'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('locale', 'ja')
            ->where('supportedLocales.vi', 'Tiếng Việt')
            ->where('supportedLocales.ja', '日本語')
            ->where('supportedLocales.en', 'English')
            ->where('translationNamespace', 'auth.login')
            ->where('translations.auth.login.title', 'Learning Management System にサインイン')
            ->where('translations.auth.login.password', 'パスワード')
            ->where('translations.auth.failed', 'ログイン情報が登録内容と一致しません。')
            ->where('translations.common.navigation.dashboard', 'ダッシュボード')
            ->where('translations.common.navigation.lms_content', 'コンテンツ')
            ->where('translations.common.navigation.lms_assessment', '評価')
            ->where('translations.common.navigation.lms_teaching', '授業')
            ->missing('translations.core')
            ->missing('translations.lms'));
});

test('inertia shares only common and the current screen translation namespace', function () {
    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->where('locale', 'en')
            ->where('translationNamespace', 'core.welcome')
            ->where('translations.common.navigation.dashboard', 'Dashboard')
            ->where('translations.core.welcome.head_title', 'Home')
            ->missing('translations.auth')
            ->missing('translations.core.dashboard')
            ->missing('translations.lms'));
});

test('translation payload falls back to english for missing locale keys', function () {
    $translationRoot = storage_path('framework/testing/i18n');

    File::deleteDirectory($translationRoot);
    File::ensureDirectoryExists("{$translationRoot}/en");
    File::ensureDirectoryExists("{$translationRoot}/ja");
    File::put("{$translationRoot}/en/screen.php", "<?php\n\nreturn ['title' => 'English title', 'description' => 'English description'];\n");
    File::put("{$translationRoot}/ja/screen.php", "<?php\n\nreturn ['title' => '日本語タイトル'];\n");

    config([
        'locales.translation_modules' => [
            'testing' => $translationRoot,
        ],
        'locales.route_namespaces' => [
            'testing.i18n-fallback' => 'testing.screen',
        ],
    ]);

    Route::middleware('web')->get('/_testing/i18n-fallback', fn () => inertia('welcome'))
        ->name('testing.i18n-fallback');

    $response = $this
        ->withSession(['locale' => 'ja'])
        ->get('/_testing/i18n-fallback');

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->where('locale', 'ja')
            ->where('translationNamespace', 'testing.screen')
            ->where('translations.testing.screen.title', '日本語タイトル')
            ->where('translations.testing.screen.description', 'English description'));
});

test('lms pages share only common and their current screen translation namespace', function () {
    $company = Company::factory()->create();
    $user = grantInertiaLocaleLmsPermission(
        User::factory()->for($company)->create(['preferred_locale' => 'ja']),
        Permission::LmsMediaManage,
    );

    $response = $this
        ->actingAs($user)
        ->get(route('lms.media.index'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/media/index', false)
            ->where('locale', 'ja')
            ->where('translationNamespace', 'lms.media.index')
            ->where('translations.common.navigation.dashboard', 'ダッシュボード')
            ->where('translations.common.navigation.lms_content', 'コンテンツ')
            ->where('translations.common.navigation.lms_assessment', '評価')
            ->where('translations.common.navigation.lms_teaching', '授業')
            ->where('translations.lms.media.index.title', 'メディア')
            ->missing('translations.lms.quizzes')
            ->missing('translations.lms.question-bank'));
});

function grantInertiaLocaleLmsPermission(User $user, Permission $permission): User
{
    SpatiePermission::findOrCreate($permission->value);
    $user->givePermissionTo($permission->value);

    return $user;
}
