<?php

use Illuminate\Support\Facades\File;

test('lms pages avoid rendering serialized date props directly', function () {
    $rawDateRenderPatterns = [
        'updatedAt ?? \'-\'',
        'createdAt ?? \'-\'',
        'generatedAt ?? \'-\'',
        'dueAt ?? t(\'values.empty\')',
        'joinedAt ?? \'-\'',
        'expiresAt ?? \'-\'',
        '{version.createdAt}',
        '{snapshot.generatedAt}',
    ];

    $offenders = collect(File::allFiles(resource_path('js/modules/lms/pages')))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'tsx')
        ->flatMap(function (SplFileInfo $file) use ($rawDateRenderPatterns): array {
            $contents = File::get($file->getPathname());

            return collect($rawDateRenderPatterns)
                ->filter(fn (string $pattern): bool => str_contains($contents, $pattern))
                ->map(fn (string $pattern): string => "{$file->getRelativePathname()}: {$pattern}")
                ->all();
        })
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});
