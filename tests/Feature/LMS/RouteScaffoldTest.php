<?php

use Illuminate\Support\Facades\Route;

test('lms scaffold route uses the reserved prefix and name', function () {
    $route = Route::getRoutes()->getByName('lms.dashboard');

    expect($route)->not->toBeNull()
        ->and($route?->uri())->toBe('lms/dashboard')
        ->and($route?->methods())->toContain('GET')
        ->and($route?->middleware())->toContain('auth', 'verified');
});

test('lms student shell route uses the dedicated student prefix', function () {
    $route = Route::getRoutes()->getByName('lms.student.home');

    expect($route)->not->toBeNull()
        ->and($route?->uri())->toBe('lms/student')
        ->and($route?->methods())->toContain('GET')
        ->and($route?->middleware())->toContain('auth', 'verified');
});
