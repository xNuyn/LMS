<?php

function frontendStructureBasePath(string $path = ''): string
{
    $basePath = dirname(__DIR__, 3);

    return $path === '' ? $basePath : $basePath.DIRECTORY_SEPARATOR.$path;
}

test('frontend convention directories exist', function () {
    $directories = [
        'resources/js/modules/core/components',
        'resources/js/modules/core/components/common',
        'resources/js/modules/core/components/dashboard',
        'resources/js/modules/core/components/forms',
        'resources/js/modules/core/components/layout',
        'resources/js/modules/core/components/settings',
        'resources/js/modules/core/layouts',
        'resources/js/modules/core/pages',
        'resources/js/modules/lms/components',
        'resources/js/modules/lms/components/common',
        'resources/js/modules/lms/layouts',
        'resources/js/modules/lms/pages',
        'resources/js/modules/lms/types',
        'resources/js/shared/components',
        'resources/js/shared/components/ui',
        'resources/js/shared/hooks',
        'resources/js/shared/lib',
        'resources/js/shared/types',
    ];

    foreach ($directories as $directory) {
        expect(frontendStructureBasePath($directory))->toBeDirectory();
    }
});

test('lms frontend module scaffold is present', function () {
    expect(frontendStructureBasePath('resources/js/modules/lms'))->toBeDirectory()
        ->and(frontendStructureBasePath('resources/js/modules/lms/components/common/permission-gate.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/components/common/lms-status-badge.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/components/common/lms-states.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/components/common/lms-confirm-dialog.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/components/common/lms-filter-bar.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/components/common/lms-table-shell.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/layouts/student-layout.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/pages/err/403forbidden.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/pages/err/404notfound.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/pages/dashboard/index.tsx'))->toBeFile()
        ->and(frontendStructureBasePath('resources/js/modules/lms/pages/student/home.tsx'))->toBeFile();
});

test('frontend convention does not create uppercase duplicate root folders', function () {
    $disallowedDirectories = [
        'Pages',
        'Components',
        'Layouts',
        'Hooks',
        'Types',
        'Lib',
        'pages',
        'components',
        'layouts',
        'hooks',
        'types',
        'lib',
    ];
    $entries = new DirectoryIterator(frontendStructureBasePath('resources/js'));
    $directoryNames = [];

    foreach ($entries as $entry) {
        if ($entry->isDir() && ! $entry->isDot()) {
            $directoryNames[] = $entry->getFilename();
        }
    }

    foreach ($disallowedDirectories as $directory) {
        expect($directoryNames)->not->toContain($directory);
    }
});

test('shadcn ui base layer remains available', function () {
    $components = [
        'alert',
        'badge',
        'button',
        'card',
        'dialog',
        'input',
        'label',
        'select',
        'sonner',
        'table',
        'tabs',
        'tooltip',
    ];

    foreach ($components as $component) {
        expect(frontendStructureBasePath("resources/js/shared/components/ui/{$component}.tsx"))->toBeFile();
    }
});

test('shared components root only contains global shadcn layout components', function () {
    $componentsPath = frontendStructureBasePath('resources/js/shared/components');
    $files = new DirectoryIterator($componentsPath);
    $rootComponents = [];

    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'tsx') {
            $rootComponents[] = $file->getFilename();
        }
    }

    sort($rootComponents);

    expect($rootComponents)->toBe([
        'app-sidebar.tsx',
        'chart-area-interactive.tsx',
        'confirm-dialog.tsx',
        'data-table.tsx',
        'mode-toggle.tsx',
        'nav-documents.tsx',
        'nav-group.tsx',
        'nav-main.tsx',
        'nav-notifications.tsx',
        'nav-secondary.tsx',
        'nav-user.tsx',
        'section-cards.tsx',
        'site-header.tsx',
    ]);
});

test('shadcn aliases keep the stable frontend import paths', function () {
    $componentsJson = json_decode(
        file_get_contents(frontendStructureBasePath('components.json')),
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    expect($componentsJson['aliases'])->toMatchArray([
        'components' => '@/shared/components',
        'hooks' => '@/shared/hooks',
        'lib' => '@/shared/lib',
        'ui' => '@/shared/components/ui',
        'utils' => '@/shared/lib/utils',
    ]);
});

test('frontend smoke baseline is wired through package scripts', function () {
    $packageJson = json_decode(
        file_get_contents(frontendStructureBasePath('package.json')),
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    expect($packageJson['scripts'])
        ->toHaveKey('test:frontend')
        ->toHaveKey('wayfinder:generate')
        ->and($packageJson['scripts']['test:frontend'])
        ->toContain('lint:check')
        ->toContain('types:check')
        ->toContain('build')
        ->and($packageJson['scripts']['lint:check'])
        ->toContain('wayfinder:generate')
        ->and($packageJson['scripts']['types:check'])
        ->toContain('wayfinder:generate')
        ->and($packageJson['scripts']['wayfinder:generate'])
        ->toContain('wayfinder:generate --with-form');
});

test('inertia react entrypoint remains smoke testable', function () {
    $entrypoint = file_get_contents(frontendStructureBasePath('resources/js/app.tsx'));

    expect($entrypoint)
        ->toContain('createInertiaApp')
        ->toContain('resolveModulePage')
        ->toContain('./modules/core/pages/**/*.tsx')
        ->toContain('./modules/lms/pages/**/*.tsx')
        ->toContain("name.startsWith('lms/')")
        ->toContain('<StrictMode>')
        ->toContain('<AppProviders>')
        ->toContain('<TooltipProvider')
        ->toContain('<Toaster />');
});

test('lms frontend links use generated wayfinder route helpers', function () {
    $navigation = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/navigation.ts'));
    $dashboard = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/pages/dashboard/index.tsx'));

    expect($navigation)
        ->toContain("from '@/routes/lms'")
        ->toContain("from '@/routes/lms/courses'")
        ->toContain("from '@/routes/lms/quizzes'")
        ->toContain("from '@/routes/lms/question-bank'")
        ->toContain("from '@/routes/lms/media'")
        ->not->toContain("href: '/lms/dashboard'")
        ->and($dashboard)
        ->toContain("from '@/routes/lms'")
        ->not->toContain("href: '/lms/dashboard'");
});

test('completed lms phase 2 management screens are reachable from sidebar navigation', function () {
    $navigation = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/navigation.ts'));

    expect($navigation)
        ->toContain("key: 'lms-courses'")
        ->toContain('lmsCoursesIndex.url()')
        ->toContain("key: 'lms-quizzes'")
        ->toContain('lmsQuizzesIndex.url()')
        ->toContain("key: 'lms-question-bank'")
        ->toContain('lmsQuestionBankIndex.url()')
        ->toContain("key: 'lms-media'")
        ->toContain('lmsMediaIndex.url()')
        ->toContain("permissionsAny: ['lms.content.view', 'lms.media.manage']")
        ->not->toContain("key: 'lms-assessments'");
});

test('lms teaching navigation is visible for staff role without broad report permissions', function () {
    $navigation = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/navigation.ts'));
    $sidebar = file_get_contents(frontendStructureBasePath('resources/js/shared/components/app-sidebar.tsx'));
    $types = file_get_contents(frontendStructureBasePath('resources/js/shared/navigation/sidebar.ts'));

    expect($navigation)
        ->toContain("const teachingOperationalRoles = ['staff']")
        ->toContain("key: 'lms-teaching'")
        ->toContain('rolesAny: teachingOperationalRoles')
        ->toContain("permission: 'lms.report.organization.view'")
        ->and($sidebar)
        ->toContain('const hasNavigationAccess')
        ->toContain('matchesPermission || matchesRole')
        ->toContain("from '@/routes/lms/teacher'")
        ->and($types)
        ->toContain('rolesAny?: string[]');
});

test('lms student shell does not import the management sidebar layout', function () {
    $entrypoint = file_get_contents(frontendStructureBasePath('resources/js/app.tsx'));
    $studentLayout = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/layouts/student-layout.tsx'));

    expect($entrypoint)
        ->toContain("name.startsWith('lms/student/')")
        ->toContain('StudentLayout')
        ->and($studentLayout)
        ->not->toContain('AppSidebar')
        ->not->toContain('SidebarProvider')
        ->toContain("from '@/routes/lms/student'");
});

test('lms error screens use dedicated safe state components', function () {
    $forbidden = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/pages/err/403forbidden.tsx'));
    $notFound = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/pages/err/404notfound.tsx'));
    $states = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/components/common/lms-states.tsx'));

    expect($forbidden)
        ->toContain('LmsForbiddenState')
        ->toContain('layout = null')
        ->and($notFound)
        ->toContain('LmsNotFoundState')
        ->toContain('layout = null')
        ->and($states)
        ->toContain('LmsLockedState')
        ->toContain('LmsClosedState')
        ->toContain('LmsDeadlinePassedState');
});

test('lms runtime and dashboard pages use shared state components for empty and processing states', function () {
    $studentAssignment = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/pages/student/assignments/show.tsx'));
    $studentProgress = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/pages/student/progress/index.tsx'));
    $teacherDashboard = file_get_contents(frontendStructureBasePath('resources/js/modules/lms/pages/teacher/dashboard.tsx'));

    expect($studentAssignment)
        ->toContain('LmsDeadlinePassedState')
        ->toContain('LmsProcessingState')
        ->toContain('LmsSuccessState')
        ->toContain('LmsErrorState')
        ->and($studentProgress)
        ->toContain('LmsEmptyState')
        ->and($teacherDashboard)
        ->toContain('LmsEmptyState')
        ->toContain('emptyTitle')
        ->toContain('emptyDescription');
});
