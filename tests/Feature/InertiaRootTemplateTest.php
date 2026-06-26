<?php

test('root template only declares the inertia app entrypoint', function () {
    $template = file_get_contents(resource_path('views/app.blade.php'));

    expect($template)
        ->toContain("@vite(['resources/css/app.css', 'resources/js/app.tsx'])")
        ->not->toContain('$pageComponentPath')
        ->not->toContain('resources/js/modules/core/pages/{$pageComponent}.tsx')
        ->not->toContain('resources/js/modules/lms/pages/');
});
