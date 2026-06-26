<?php

namespace Modules\Core\Support;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;

class ModuleRegistry
{
    /**
     * @return list<array{
     *     key: string,
     *     name: string,
     *     description: string,
     *     href: string,
     *     status: string,
     *     accent: string,
     *     metrics: array<string, int>
     * }>
     */
    public function all(?User $user = null): array
    {
        $modules = [
            [
                'key' => 'core',
                'name' => 'Core Administration',
                'description' => 'Company context, users, roles, permissions, profile, and security settings.',
                'href' => route('profile.edit'),
                'status' => 'base',
                'accent' => 'zinc',
                'metrics' => [
                    'companies' => 1,
                    'users' => 0,
                    'roles' => 0,
                ],
            ],
        ];

        if ($user?->can(Permission::LmsDashboardView->value)) {
            $modules[] = [
                'key' => 'lms',
                'name' => 'Learning Management',
                'description' => 'Japanese courses, classrooms, assignments, assessment, and learning reports.',
                'href' => route('lms.dashboard'),
                'status' => 'active',
                'accent' => 'emerald',
                'metrics' => [
                    'courses' => 0,
                    'classes' => 0,
                    'learners' => 0,
                ],
            ];
        }

        return $modules;
    }
}
