<?php

use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::get('/_testing/error-web', fn () => abort(404))->middleware('web');
    Route::get('/_testing/error-forbidden', fn () => abort(403))->middleware('web');
    Route::get('/lms/_testing/error-web', fn () => abort(404))->middleware('web');
    Route::get('/lms/_testing/error-forbidden', fn () => abort(403))->middleware('web');
    Route::get('/health/_testing-error', fn () => abort(404))->middleware('web');
});

test('web exceptions render the shared inertia error page', function () {
    $this->get('/_testing/error-web')
        ->assertNotFound()
        ->assertInertia(fn ($page) => $page
            ->component('error')
            ->where('status', 404));
});

test('web forbidden exceptions render the shared unauthorized ui state', function () {
    $this->get('/_testing/error-forbidden')
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('error')
            ->where('status', 403)
            ->where('error.code', 'FORBIDDEN'));
});

test('lms web exceptions render lms safe error pages', function () {
    $this->get('/lms/_testing/error-forbidden')
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('lms/err/403forbidden', false)
            ->where('status', 403)
            ->where('error.title', 'Access denied')
            ->where('error.code', 'FORBIDDEN'));

    $this->get('/lms/_testing/error-web')
        ->assertNotFound()
        ->assertInertia(fn ($page) => $page
            ->component('lms/err/404notfound', false)
            ->where('status', 404)
            ->where('error.title', 'LMS page not found')
            ->where('error.code', 'NOT_FOUND'));
});

test('json exceptions return a consistent error contract', function () {
    $this->getJson('/_testing/error-forbidden')
        ->assertForbidden()
        ->assertJsonPath('message', 'Access denied')
        ->assertJsonPath('error.code', 'FORBIDDEN')
        ->assertJsonPath('error.status', 403);
});

test('health exceptions render json without requiring an accept header', function () {
    config(['app.debug' => false]);

    $this->get('/health/_testing-error')
        ->assertNotFound()
        ->assertJsonStructure(['message', 'error' => ['code', 'status', 'title', 'description']])
        ->assertJsonPath('error.code', 'NOT_FOUND');
});
