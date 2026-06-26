<?php

namespace Modules\Core\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Modules\Core\Actions\Fortify\CreateNewUser;
use Modules\Core\Actions\Fortify\ResetUserPassword;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Http\Responses\LoginResponse;
use Modules\Core\Http\Responses\TwoFactorLoginResponse;
use Modules\Core\Models\User;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, TwoFactorLoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::authenticateUsing(fn (Request $request): ?User => $this->authenticateUser($request));
    }

    private function authenticateUser(Request $request): ?User
    {
        $user = User::query()
            ->where(Fortify::username(), $request->input(Fortify::username()))
            ->first();

        if (! $user instanceof User) {
            return null;
        }

        $status = $user->getAttribute('status');

        if ($status instanceof UserStatus ? $status !== UserStatus::Active : $status !== UserStatus::Active->value) {
            return null;
        }

        return Hash::check($request->string('password')->toString(), $user->password)
            ? $user
            : null;
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canRegister' => Features::enabled(Features::registration()),
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'labels' => __('auth/login'),
            'prefillEmail' => $request->string('email')->toString(),
            'registerUrl' => $this->authSwitchUrl('register', $request),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn (Request $request) => Inertia::render('auth/register', [
            'emailLocked' => $request->filled('invitation') && $request->filled('email'),
            'labels' => __('auth/register'),
            'loginUrl' => $this->authSwitchUrl('login', $request),
            'passwordRules' => Password::default()->toPasswordRulesString(),
            'prefillEmail' => $request->string('email')->toString(),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'labels' => __('auth/reset-password'),
            'passwordRules' => Password::default()->toPasswordRulesString(),
            'token' => $request->route('token'),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'labels' => __('auth/forgot-password'),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'labels' => __('auth/verify-email'),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge', [
            'labels' => __('auth/two-factor-challenge'),
        ]));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password', [
            'labels' => __('auth/confirm-password'),
        ]));
    }

    private function authSwitchUrl(string $route, Request $request): string
    {
        $query = [];

        if ($request->filled('email')) {
            $query['email'] = $request->string('email')->toString();
        }

        if ($request->filled('invitation')) {
            $query['invitation'] = $request->string('invitation')->toString();
        }

        return route($route, $query);
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
