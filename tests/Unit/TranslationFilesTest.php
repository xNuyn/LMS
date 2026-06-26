<?php

test('initial translation namespaces exist in their owning module for every supported locale', function () {
    foreach (supportedTranslationLocales() as $locale) {
        foreach (expectedTranslationNamespaces() as $owner => $namespaces) {
            foreach ($namespaces as $namespace) {
                expect(langFilePath($owner, $locale, $namespace))->toBeFile();
            }
        }
    }
});

test('initial translation namespaces keep matching keys across locales', function () {
    foreach (expectedTranslationNamespaces() as $owner => $namespaces) {
        foreach ($namespaces as $namespace) {
            $englishKeys = flattenedTranslationKeys(require langFilePath($owner, 'en', $namespace));

            foreach (supportedTranslationLocales() as $locale) {
                $localeKeys = flattenedTranslationKeys(require langFilePath($owner, $locale, $namespace));

                expect($localeKeys)->toBe($englishKeys);
            }
        }
    }
});

/**
 * @return list<string>
 */
function supportedTranslationLocales(): array
{
    return ['en', 'vi', 'ja'];
}

/**
 * @return array<string, list<string>>
 */
function expectedTranslationNamespaces(): array
{
    return [
        'global' => [
            'common',
            'auth',
            'auth.confirm-password',
            'auth.forgot-password',
            'auth.login',
            'auth.reset-password',
            'auth.two-factor-challenge',
            'auth.verify-email',
        ],
        'core' => [
            'dashboard',
            'error',
            'modules.index',
            'notifications.index',
            'sample',
            'settings',
            'user',
            'welcome',
        ],
        'lms' => [
            'dashboard.index',
            'classrooms.index',
            'classrooms.create',
            'classrooms.edit',
            'classrooms.show',
            'classrooms.members',
            'classrooms.curriculum',
            'classrooms.assignments',
            'classrooms.gradebook',
            'invitations.show',
            'courses.index',
            'courses.create',
            'courses.edit',
            'courses.show',
            'lessons.create',
            'lessons.edit',
            'lessons.preview',
            'media.index',
            'question-bank.index',
            'question-bank.create',
            'question-bank.edit',
            'question-bank.show',
            'quizzes.index',
            'quizzes.create',
            'quizzes.edit',
            'quizzes.preview',
            'quizzes.show',
            'student.home',
            'student.classes.index',
            'student.classes.show',
            'student.learning.course',
            'student.learning.lesson',
            'student.assignments.index',
            'student.assignments.show',
            'student.feedback.index',
            'student.feedback.show',
            'student.notifications.index',
            'student.progress.index',
            'teacher.dashboard',
            'teacher.classes',
            'teacher.analytics',
            'teacher.learner',
            'teacher.ungraded',
            'teacher.overdue',
        ],
    ];
}

function langFilePath(string $owner, string $locale, string $namespace): string
{
    $basePath = dirname(__DIR__, 2);
    $relativePath = str_replace('.', DIRECTORY_SEPARATOR, $namespace);

    if ($owner === 'global') {
        return "{$basePath}/lang/{$locale}/{$relativePath}.php";
    }

    return "{$basePath}/modules/{$owner}/lang/{$locale}/{$relativePath}.php";
}

/**
 * @param  array<string, mixed>  $translations
 * @return list<string>
 */
function flattenedTranslationKeys(array $translations, string $prefix = ''): array
{
    $keys = [];

    foreach ($translations as $key => $value) {
        $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

        if (is_array($value)) {
            array_push($keys, ...flattenedTranslationKeys($value, $path));

            continue;
        }

        $keys[] = $path;
    }

    sort($keys);

    return $keys;
}
