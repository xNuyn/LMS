<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Inertia\Middleware;
use Modules\Core\Services\NotificationCenterService;
use Modules\Core\Support\CompanyContext;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly NotificationCenterService $notificationCenter,
    ) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $company = $this->companyContext->company();
        $translationNamespace = $this->translationNamespace($request);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'supportedLocales' => config('locales.supported', []),
            'translationNamespace' => $translationNamespace,
            'translations' => fn () => $this->translationsForLocale(app()->getLocale(), $translationNamespace),
            'auth' => [
                'user' => $user,
                'roles' => fn () => $user?->getRoleNames()
                    ->map(fn (string $role): array => [
                        'value' => $role,
                        'label' => str($role)->replace('_', ' ')->title()->toString(),
                    ])
                    ->values()
                    ->all() ?? [],
                'permissions' => fn () => $user?->getAllPermissions()
                    ->pluck('name')
                    ->values()
                    ->all() ?? [],
            ],
            'notificationCenter' => fn () => $user ? $this->notificationCenter->summary($user) : [
                'unreadCount' => 0,
                'items' => [],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'currentCompany' => fn () => $company ? [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
            ] : null,
            'lmsConfig' => fn () => [
                'assignments' => [
                    'maxFileSizeKb' => config('lms.assignments.max_file_size_kb', 10240),
                    'allowedExtensions' => explode(',', config('lms.assignments.allowed_extensions', 'pdf,docx')),
                    'allowedMimetypes' => explode(',', config('lms.assignments.allowed_mimetypes', 'application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document')),
                ],
            ],
        ];
    }

    private function translationNamespace(Request $request): ?string
    {
        $routeName = $request->route()?->getName();

        if ($routeName === null) {
            return null;
        }

        $namespaces = config('locales.route_namespaces', []);

        return is_string($namespaces[$routeName] ?? null)
            ? $namespaces[$routeName]
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function translationsForLocale(string $locale, ?string $translationNamespace): array
    {
        $translations = $this->translationNamespaceLines($locale, 'common');

        if ($translationNamespace === null) {
            return $translations;
        }

        if (str($translationNamespace)->startsWith('auth.')) {
            $translations = array_replace_recursive($translations, $this->translationNamespaceLines($locale, 'auth'));
        }

        if (str($translationNamespace)->startsWith('lms.student.') && $translationNamespace !== 'lms.student.home') {
            $homeTranslations = $this->translationNamespaceLines($locale, 'lms.student.home');
            $homeLines = Arr::get($homeTranslations, 'lms.student.home', []);
            $homeMapped = [];
            Arr::set($homeMapped, $translationNamespace, $homeLines);
            $translations = array_replace_recursive($translations, $homeMapped);
        }

        return array_replace_recursive(
            $translations,
            $this->translationNamespaceLines($locale, $translationNamespace),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function translationNamespaceLines(string $locale, string $namespace): array
    {
        $fallbackLocale = config('locales.fallback', 'en');
        $lines = $this->translationFileLines($locale, $namespace);

        if ($fallbackLocale !== $locale) {
            $lines = array_replace_recursive(
                $this->translationFileLines($fallbackLocale, $namespace),
                $lines,
            );
        }

        if ($lines === []) {
            return [];
        }

        $translations = [];
        Arr::set($translations, $namespace, $lines);

        return $translations;
    }

    /**
     * @return array<string, mixed>
     */
    private function translationFileLines(string $locale, string $namespace): array
    {
        $path = $this->translationFilePath($locale, $namespace);

        if ($path === null || ! File::isFile($path)) {
            return [];
        }

        $lines = require $path;

        return is_array($lines) ? $lines : [];
    }

    private function translationFilePath(string $locale, string $namespace): ?string
    {
        $segments = explode('.', $namespace);

        if (! $this->hasValidTranslationSegments([$locale, ...$segments])) {
            return null;
        }

        /** @var array<string, string> $modulePaths */
        $modulePaths = config('locales.translation_modules', []);
        $module = $segments[0];

        if (is_string($modulePaths[$module] ?? null)) {
            $relativePath = implode(DIRECTORY_SEPARATOR, array_slice($segments, 1));

            return $modulePaths[$module].DIRECTORY_SEPARATOR.$locale.DIRECTORY_SEPARATOR.$relativePath.'.php';
        }

        return lang_path($locale.DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, $segments).'.php');
    }

    /**
     * @param  list<string>  $segments
     */
    private function hasValidTranslationSegments(array $segments): bool
    {
        foreach ($segments as $segment) {
            if (! preg_match('/^[A-Za-z0-9_-]+$/', $segment)) {
                return false;
            }
        }

        return true;
    }
}
