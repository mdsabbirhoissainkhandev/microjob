<?php

use App\Http\Controllers\Web\AuthController;
use Illuminate\Support\Facades\Route;

// ── Root redirect ─────────────────────────────────────────────────────────────
Route::get('/', fn () => redirect('/marketplace'));

// ── Guest-only auth routes ────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',    [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login',   [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register',[AuthController::class, 'register']);
});

// ── Logout ────────────────────────────────────────────────────────────────────
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ── Public pages (no auth required) ──────────────────────────────────────────
Route::get('/marketplace',      fn () => view('marketplace.index'));
Route::get('/marketplace/{id}', fn ($id) => view('marketplace.show', ['projectId' => $id]));

// ── Authenticated pages ───────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    // Projects (Owner)
    Route::get('/my-projects',                     fn () => view('projects.index'));
    Route::get('/my-projects/create',              fn () => view('projects.create'));
    Route::get('/my-projects/{id}/applicants',     fn ($id) => view('projects.applicants', ['projectId' => $id]));

    // Tester
    Route::get('/my-applications', fn () => view('applications.index'));
    Route::get('/my-assignments',  fn () => view('assignments.index'));
    Route::get('/assignments/{id}',fn ($id) => view('assignments.show', ['assignmentId' => $id]));

    // Finance / Social
    Route::get('/wallet',          fn () => view('wallet.index'));
    Route::get('/notifications',   fn () => view('notifications.index'));
    Route::get('/disputes',        fn () => view('disputes.index'));
    Route::get('/profile',         fn () => view('profile.index'));

    // Admin
    Route::get('/admin', fn () => view('admin.index'));

    // Payment results
    Route::get('/payment/success', fn () => view('payment.success'));
    Route::get('/payment/failed',  fn () => view('payment.failed'));
});
