<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * @var array<string, list<Permission>>
     */
    private const ROLE_PERMISSIONS = [
        Role::SuperAdmin->value => [],
        Role::CompanyAdmin->value => [
            Permission::CompanyView,
            Permission::CompanyUpdate,
            Permission::UsersView,
            Permission::UsersCreate,
            Permission::UsersUpdate,
            Permission::UsersDeactivate,
            Permission::UsersAssignRoles,
            Permission::ProfileView,
            Permission::ProfileUpdate,
            Permission::PasswordChange,
            Permission::LmsDashboardView,
            Permission::LmsContentView,
            Permission::LmsContentCreate,
            Permission::LmsContentUpdate,
            Permission::LmsContentPublish,
            Permission::LmsContentArchive,
            Permission::LmsMediaManage,
            Permission::LmsClassroomView,
            Permission::LmsClassroomCreate,
            Permission::LmsClassroomUpdate,
            Permission::LmsClassroomArchive,
            Permission::LmsMemberManage,
            Permission::LmsAssignmentManage,
            Permission::LmsGradeManage,
            Permission::LmsReportTeacherView,
            Permission::LmsReportOrganizationView,
        ],
        Role::Manager->value => [
            Permission::ProfileView,
            Permission::ProfileUpdate,
            Permission::PasswordChange,
            Permission::LmsDashboardView,
            Permission::LmsContentView,
            Permission::LmsContentCreate,
            Permission::LmsContentUpdate,
            Permission::LmsContentPublish,
            Permission::LmsContentArchive,
            Permission::LmsMediaManage,
            Permission::LmsClassroomView,
            Permission::LmsClassroomCreate,
            Permission::LmsClassroomUpdate,
            Permission::LmsClassroomArchive,
            Permission::LmsMemberManage,
            Permission::LmsAssignmentManage,
            Permission::LmsGradeManage,
            Permission::LmsReportTeacherView,
        ],
        Role::Staff->value => [
            Permission::ProfileView,
            Permission::ProfileUpdate,
            Permission::PasswordChange,
        ],
        Role::Guest->value => [
            Permission::ProfileView,
            Permission::ProfileUpdate,
            Permission::PasswordChange,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            foreach (Permission::cases() as $permission) {
                SpatiePermission::findOrCreate($permission->value);
            }

            foreach (Role::cases() as $role) {
                SpatieRole::findOrCreate($role->value)
                    ->syncPermissions($this->permissionValuesFor($role));
            }
        }, 3);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return list<string>
     */
    private function permissionValuesFor(Role $role): array
    {
        if ($role === Role::SuperAdmin) {
            return Permission::values();
        }

        return array_map(
            static fn (Permission $permission): string => $permission->value,
            self::ROLE_PERMISSIONS[$role->value],
        );
    }
}
