<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Role;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\DefaultCompany;

class InitialDemoDataSeeder extends Seeder
{
    private const ADMIN_PASSWORD = 'Pass@123';

    /**
     * @var array<int, array{name: string, email: string, role: Role}>
     */
    private const DEMO_USERS = [
        ['name' => 'Super Admin', 'email' => 'admin@example.com', 'role' => Role::SuperAdmin],
        ['name' => 'Company Admin', 'email' => 'company.admin@example.com', 'role' => Role::CompanyAdmin],
        ['name' => 'Manager User', 'email' => 'manager@example.com', 'role' => Role::Manager],
        ['name' => 'Staff User', 'email' => 'staff@example.com', 'role' => Role::Staff],
        ['name' => 'Guest User', 'email' => 'guest@example.com', 'role' => Role::Guest],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $company = $this->seedCompany();
            $this->seedUsers($company);
        }, 3);
    }

    private function seedCompany(): Company
    {
        $company = Company::withTrashed()->updateOrCreate(
            ['slug' => DefaultCompany::SLUG],
            [
                'name' => DefaultCompany::NAME,
                'is_active' => true,
                'settings' => [],
            ],
        );

        if ($company->trashed()) {
            $company->restore();
        }

        return $company;
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(Company $company): array
    {
        $usersByEmail = [];

        foreach (self::DEMO_USERS as $demoUser) {
            $user = User::withTrashed()->updateOrCreate(
                ['email' => $demoUser['email']],
                [
                    'company_id' => $company->id,
                    'name' => $demoUser['name'],
                    'password' => self::ADMIN_PASSWORD,
                    'email_verified_at' => now(),
                    'status' => UserStatus::Active,
                    'privacy_level' => 1,
                    'preferred_locale' => 'en',
                    'preferred_answer_language' => null,
                    'timezone' => 'Asia/Ho_Chi_Minh',
                ],
            );

            if ($user->trashed()) {
                $user->restore();
            }

            $user->syncRoles([$demoUser['role']->value]);

            $usersByEmail[$user->email] = $user;
        }

        return $usersByEmail;
    }
}
