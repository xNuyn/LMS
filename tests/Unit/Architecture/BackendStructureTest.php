<?php

use Modules\Core\Jobs\SmokeTestQueueJob;
use Modules\Core\Providers\CoreServiceProvider;
use Modules\LMS\Providers\LmsServiceProvider;

function backendStructureBasePath(string $path = ''): string
{
    $basePath = dirname(__DIR__, 3);

    return $path === '' ? $basePath : $basePath.DIRECTORY_SEPARATOR.$path;
}

/**
 * @return array<string, string>
 */
function backendStructurePhpFiles(string $directory, string $namespace): array
{
    $path = backendStructureBasePath($directory);

    if (! is_dir($path)) {
        return [];
    }

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
    $phpFiles = [];

    foreach ($files as $file) {
        if (! $file instanceof SplFileInfo || $file->getExtension() !== 'php') {
            continue;
        }

        $relativePath = substr($file->getPathname(), strlen($path) + 1);
        $class = $namespace.'\\'.str_replace(
            [DIRECTORY_SEPARATOR, '.php'],
            ['\\', ''],
            $relativePath,
        );

        $phpFiles[$file->getPathname()] = $class;
    }

    return $phpFiles;
}

test('backend convention directories exist', function () {
    $directories = [
        'app/Http/Middleware',
        'app/Providers',
        'modules/core/Actions',
        'modules/core/Concerns',
        'modules/core/Enums',
        'modules/core/Http/Controllers',
        'modules/core/Http/Middleware',
        'modules/core/Http/Requests',
        'modules/core/Http/Responses',
        'modules/core/Jobs',
        'modules/core/lang',
        'modules/core/Models',
        'modules/core/Notifications',
        'modules/core/Policies',
        'modules/core/Providers',
        'modules/core/Rules',
        'modules/core/Services',
        'modules/core/Services/Audit',
        'modules/core/Services/Logging',
        'modules/core/Support',
        'modules/core/Support/Conversion',
        'modules/core/Support/Date',
        'modules/core/routes',
        'modules/lms/Actions',
        'modules/lms/Enums',
        'modules/lms/Http/Controllers',
        'modules/lms/Http/Middleware',
        'modules/lms/Http/Requests',
        'modules/lms/lang',
        'modules/lms/Models',
        'modules/lms/Notifications',
        'modules/lms/Policies',
        'modules/lms/Providers',
        'modules/lms/Rules',
        'modules/lms/Services',
        'modules/lms/Support',
        'modules/lms/routes',
    ];

    foreach ($directories as $directory) {
        expect(backendStructureBasePath($directory))->toBeDirectory();
    }
});

test('lms backend module scaffold is present', function () {
    expect(backendStructureBasePath('modules/lms'))->toBeDirectory()
        ->and(backendStructureBasePath('modules/lms/Providers/LmsServiceProvider.php'))->toBeFile()
        ->and(class_exists(LmsServiceProvider::class))->toBeTrue();
});

test('legacy app domain directories are not used after module extraction', function () {
    $directories = [
        'app/Actions',
        'app/Services',
        'app/DTOs',
        'app/Enums',
        'app/Exceptions',
        'app/Models',
        'app/Rules',
        'app/Support',
        'app/Http/Actions',
        'app/Http/Services',
        'app/Http/DTOs',
        'app/Http/Enums',
        'app/Http/Exceptions',
    ];

    foreach ($directories as $directory) {
        expect(backendStructureBasePath($directory))->not->toBeDirectory();
    }
});

test('backend convention classes use their psr 4 namespaces', function (string $directory, string $namespace) {
    expect(backendStructureBasePath($directory))->toBeDirectory();

    foreach (backendStructurePhpFiles($directory, $namespace) as $path => $class) {
        expect(file_get_contents($path))->toContain("namespace {$namespace}");
        expect(class_exists($class) || enum_exists($class) || interface_exists($class) || trait_exists($class))->toBeTrue();
    }
})->with([
    'core actions' => ['modules/core/Actions', 'Modules\\Core\\Actions'],
    'core concerns' => ['modules/core/Concerns', 'Modules\\Core\\Concerns'],
    'core controllers' => ['modules/core/Http/Controllers', 'Modules\\Core\\Http\\Controllers'],
    'core middleware' => ['modules/core/Http/Middleware', 'Modules\\Core\\Http\\Middleware'],
    'core requests' => ['modules/core/Http/Requests', 'Modules\\Core\\Http\\Requests'],
    'core responses' => ['modules/core/Http/Responses', 'Modules\\Core\\Http\\Responses'],
    'core jobs' => ['modules/core/Jobs', 'Modules\\Core\\Jobs'],
    'core models' => ['modules/core/Models', 'Modules\\Core\\Models'],
    'core notifications' => ['modules/core/Notifications', 'Modules\\Core\\Notifications'],
    'core policies' => ['modules/core/Policies', 'Modules\\Core\\Policies'],
    'core providers' => ['modules/core/Providers', 'Modules\\Core\\Providers'],
    'core rules' => ['modules/core/Rules', 'Modules\\Core\\Rules'],
    'core services' => ['modules/core/Services', 'Modules\\Core\\Services'],
    'core support' => ['modules/core/Support', 'Modules\\Core\\Support'],
    'lms controllers' => ['modules/lms/Http/Controllers', 'Modules\\LMS\\Http\\Controllers'],
    'lms enums' => ['modules/lms/Enums', 'Modules\\LMS\\Enums'],
    'lms models' => ['modules/lms/Models', 'Modules\\LMS\\Models'],
    'lms policies' => ['modules/lms/Policies', 'Modules\\LMS\\Policies'],
    'lms providers' => ['modules/lms/Providers', 'Modules\\LMS\\Providers'],
]);

test('enum convention classes are php enums', function (string $directory, string $namespace) {
    foreach (backendStructurePhpFiles($directory, $namespace) as $class) {
        expect(enum_exists($class))->toBeTrue();
        expect(new ReflectionEnum($class))->isBacked()->toBeTrue();
    }
})->with([
    'core enums' => ['modules/core/Enums', 'Modules\\Core\\Enums'],
    'lms enums' => ['modules/lms/Enums', 'Modules\\LMS\\Enums'],
]);

arch('core enum classes follow the enum convention')
    ->expect('Modules\\Core\\Enums')
    ->toBeEnums();

test('module providers stay registered in the application bootstrap', function () {
    $providers = require backendStructureBasePath('bootstrap/providers.php');

    expect($providers)->toContain(CoreServiceProvider::class)
        ->and($providers)->toContain(LmsServiceProvider::class)
        ->and($providers)->not->toContain('Modules\\KG\\Providers\\KGServiceProvider')
        ->and($providers)->not->toContain('Modules\\PM\\Providers\\PMServiceProvider');
});

test('backend source contains no debug leftovers', function () {
    $directories = ['app', 'bootstrap', 'config', 'database', 'modules', 'routes'];
    $debugPattern = '/(?<![A-Za-z0-9_])(dd|dump|ray|var_dump|print_r)\s*\(|debugger\s*;/';

    foreach ($directories as $directory) {
        foreach (backendStructurePhpFiles($directory, 'App') as $path => $class) {
            preg_match($debugPattern, file_get_contents($path), $matches);

            expect($matches)->toBe([]);
        }
    }
});

test('module controllers delegate data access to actions services or resources', function () {
    $controllerNamespaces = [
        ['modules/core/Http/Controllers', 'Modules\\Core\\Http\\Controllers'],
        ['modules/lms/Http/Controllers', 'Modules\\LMS\\Http\\Controllers'],
    ];
    $dataAccessPattern = '/::query\s*\(|->whereHas\s*\(|->withCount\s*\(|->paginate\s*\(|->count\s*\(/';

    foreach ($controllerNamespaces as [$directory, $namespace]) {
        foreach (backendStructurePhpFiles($directory, $namespace) as $path => $class) {
            preg_match($dataAccessPattern, file_get_contents($path), $matches);

            expect($matches)->toBe([], "{$class} should delegate query work outside the controller.");
        }
    }
});

test('modules use common logging services instead of the log facade', function () {
    foreach (backendStructurePhpFiles('modules', 'Modules') as $path => $class) {
        $contents = file_get_contents($path);

        expect($contents)->not->toContain('Illuminate\\Support\\Facades\\Log')
            ->and($contents)->not->toContain('Log::', "{$class} should use a module/common logger wrapper.");
    }
});

test('queue jobs declare retry policy and failure hooks', function (string $jobClass) {
    $reflection = new ReflectionClass($jobClass);

    expect($reflection->hasProperty('tries'))->toBeTrue()
        ->and($reflection->hasMethod('failed'))->toBeTrue();
})->with([
    SmokeTestQueueJob::class,
]);
