<?php

use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\DefaultCompany;
use Spatie\Permission\Models\Permission as SpatiePermission;

test('module hub renders available modules for authenticated users', function () {
    $company = Company::factory()->create([
        'name' => DefaultCompany::NAME,
        'slug' => DefaultCompany::SLUG,
    ]);
    $user = User::factory()->for($company)->create();

    $this->actingAs($user)
        ->get(route('modules.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('modules/index')
            ->where('modules.0.key', 'core')
            ->where('modules.0.href', route('profile.edit'))
            ->missing('modules.1')
        );
});

test('module hub renders lms entry only for authorized users', function () {
    $company = Company::factory()->create();
    $user = User::factory()->for($company)->create();

    SpatiePermission::findOrCreate(Permission::LmsDashboardView->value);
    $user->givePermissionTo(Permission::LmsDashboardView->value);

    $this->actingAs($user)
        ->get(route('modules.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('modules/index')
            ->where('modules.1.key', 'lms')
            ->where('modules.1.href', route('lms.dashboard'))
            ->where('auth.permissions.0', Permission::LmsDashboardView->value)
        );
});

test('lms dashboard route is registered under the module prefix', function () {
    expect(route('lms.dashboard', absolute: false))->toBe('/lms/dashboard')
        ->and(route('dashboard', absolute: false))->toBe('/dashboard');
});
