<?php

use App\Http\Middleware\BlockCoreManagementForOperationalRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\Admin\UserController;
use Modules\Core\Http\Controllers\LocaleController;
use Modules\Core\Http\Controllers\NotificationController;
use Modules\Core\Http\Controllers\SampleItemController;
use Modules\Core\Support\ModuleRegistry;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function (): void {
    Route::patch('locale', LocaleController::class)->name('locale.update');
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::middleware(BlockCoreManagementForOperationalRoles::class)->group(function (): void {
        Route::inertia('dashboard', 'dashboard')->name('dashboard');
        Route::get('modules', fn (Request $request, ModuleRegistry $modules) => inertia('modules/index', [
            'modules' => $modules->all($request->user()),
        ]))->name('modules.index');

        Route::get('sample-list', [SampleItemController::class, 'index'])->name('sample.index');
        Route::get('sample-workbench', [SampleItemController::class, 'workbench'])->name('sample.workbench');
        Route::get('sample-create', [SampleItemController::class, 'create'])->name('sample.create');
        Route::post('sample-create', [SampleItemController::class, 'store'])->name('sample.store');
        Route::get('sample-detail', [SampleItemController::class, 'detail'])->name('sample.detail');
        Route::get('sample-detail/{sampleItem}', [SampleItemController::class, 'show'])->name('sample.show');
        Route::get('sample-update', [SampleItemController::class, 'updateSample'])->name('sample.update-sample');
        Route::get('sample-update/{sampleItem}', [SampleItemController::class, 'edit'])->name('sample.edit');
        Route::patch('sample-update/{sampleItem}', [SampleItemController::class, 'update'])->name('sample.update');
        Route::delete('sample-delete/{sampleItem}', [SampleItemController::class, 'destroy'])->name('sample.destroy');
        Route::get('sample-dialogs', [SampleItemController::class, 'dialogs'])->name('sample.dialogs');
        Route::inertia('sample-errors', 'sample/errors')->name('sample.errors');

        Route::get('sample-error-400', fn () => abort(400))->name('sample.error.400');
        Route::get('sample-error-403', fn () => abort(403))->name('sample.error.403');
        Route::get('sample-error-404', fn () => abort(404))->name('sample.error.404');
        Route::get('sample-error-500', fn () => abort(500))->name('sample.error.500');

        Route::get('admin/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('admin/users/create', [UserController::class, 'create'])->name('admin.users.create');
        Route::post('admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('admin/users/{user}', [UserController::class, 'show'])->name('admin.users.show');
        Route::patch('admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    });

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
});

require __DIR__.'/settings.php';
