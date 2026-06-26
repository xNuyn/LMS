<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\DefaultCompany;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;

test('initial demo data seeds company users roles and permissions', function () {
    $this->seed(DatabaseSeeder::class);

    $company = Company::query()->where('slug', DefaultCompany::SLUG)->firstOrFail();

    expect($company->name)->toBe(DefaultCompany::NAME)
        ->and($company->is_active)->toBeTrue()
        ->and(SpatieRole::query()->count())->toBe(count(Role::cases()))
        ->and(SpatiePermission::query()->count())->toBe(count(Permission::cases()));

    $expectedUsers = [
        'admin@example.com' => ['name' => 'Super Admin', 'role' => Role::SuperAdmin],
        'company.admin@example.com' => ['name' => 'Company Admin', 'role' => Role::CompanyAdmin],
        'manager@example.com' => ['name' => 'Manager User', 'role' => Role::Manager],
        'staff@example.com' => ['name' => 'Staff User', 'role' => Role::Staff],
        'guest@example.com' => ['name' => 'Guest User', 'role' => Role::Guest],
    ];

    foreach ($expectedUsers as $email => $expected) {
        $user = User::query()->where('email', $email)->firstOrFail();

        expect($user->company_id)->toBe($company->id)
            ->and($user->name)->toBe($expected['name'])
            ->and(Hash::check('Pass@123', $user->password))->toBeTrue()
            ->and($user->email_verified_at)->not->toBeNull()
            ->and($user->hasRole($expected['role']->value))->toBeTrue();
    }

    expect(User::whereEmail('admin@example.com')->firstOrFail()->can(Permission::AdminModelSettingsUpdate->value))->toBeTrue()
        ->and(User::whereEmail('company.admin@example.com')->firstOrFail()->can(Permission::UsersAssignRoles->value))->toBeTrue()
        ->and(User::whereEmail('manager@example.com')->firstOrFail()->can(Permission::ProfileUpdate->value))->toBeTrue()
        ->and(User::whereEmail('staff@example.com')->firstOrFail()->can(Permission::PasswordChange->value))->toBeTrue()
        ->and(User::whereEmail('guest@example.com')->firstOrFail()->can(Permission::UsersView->value))->toBeFalse();
});

test('initial demo data seeder is idempotent', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Company::query()->where('slug', DefaultCompany::SLUG)->count())->toBe(1)
        ->and(User::query()->whereIn('email', [
            'admin@example.com',
            'company.admin@example.com',
            'manager@example.com',
            'staff@example.com',
            'guest@example.com',
        ])->count())->toBe(5)
        ->and(SpatieRole::query()->count())->toBe(count(Role::cases()))
        ->and(SpatiePermission::query()->count())->toBe(count(Permission::cases()));
});
