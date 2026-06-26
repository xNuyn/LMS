<?php

use Illuminate\Support\Facades\Route;
use Modules\LMS\Http\Controllers\InvitationController;

Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::get('invitations/{token}/login', [InvitationController::class, 'login'])->name('invitations.login');
Route::get('invitations/{token}/register', [InvitationController::class, 'register'])->name('invitations.register');
Route::get('invitations/{token}/claim', [InvitationController::class, 'claim'])->name('invitations.claim');
Route::post('invitations/{token}/switch-account', [InvitationController::class, 'switchAccount'])->name('invitations.switch-account');
Route::post('invitations/{token}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
