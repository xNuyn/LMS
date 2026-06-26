<?php

namespace Modules\Core\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Policies\CompanyPolicy;
use Modules\Core\Policies\UserPolicy;
use Modules\Core\Support\CompanyContext;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CompanyContext::class);

        $this->app->register(FortifyServiceProvider::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'core');

        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Route::middleware('web')->group(__DIR__.'/../routes/web.php');
    }
}
