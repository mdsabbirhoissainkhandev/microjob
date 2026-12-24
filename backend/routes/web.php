<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\PasswordResetController;
use Illuminate\Support\Facades\Route;

// ── Root redirect ─────────────────────────────────────────────────────────────
Route::get('/', fn () => view('marketplace.home'));

// ── Guest-only auth routes ────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/login/worker', [AuthController::class, 'loginWorkerForm'])->name('login.worker');
    Route::post('/login/worker', [AuthController::class, 'loginWorker']);
    Route::get('/login/employer', [AuthController::class, 'loginEmployerForm'])->name('login.employer');
    Route::post('/login/employer', [AuthController::class, 'loginEmployer']);
    Route::get('/login/admin', [AuthController::class, 'loginAdminForm'])->name('login.admin');
    Route::post('/login/admin', [AuthController::class, 'loginAdmin']);
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/register/worker', [AuthController::class, 'registerWorkerForm'])->name('register.worker');
    Route::post('/register/worker', [AuthController::class, 'registerWorker']);
    Route::get('/register/employer', [AuthController::class, 'registerEmployerForm'])->name('register.employer');
    Route::post('/register/employer', [AuthController::class, 'registerEmployer']);
    Route::get('/forgot-password', [PasswordResetController::class, 'forgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// ── Logout ────────────────────────────────────────────────────────────────────
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ── Public pages (no auth required) ──────────────────────────────────────────
Route::get('/marketplace', fn () => view('marketplace.index'));
Route::get('/marketplace/{id}', fn ($id) => view('marketplace.show', ['projectId' => $id]));
Route::get('/jobs', fn () => view('marketplace.index'));
Route::get('/freelancers', fn () => view('marketplace.freelancers'));
Route::get('/services', fn () => view('marketplace.services'));

// ── Authenticated pages ───────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    // Projects (Owner)
    Route::get('/my-projects', fn () => view('projects.index'));
    Route::get('/my-projects/create', fn () => view('projects.create'));
    Route::get('/my-projects/{id}/applicants', fn ($id) => view('projects.applicants', ['projectId' => $id]));

    // Tester
    Route::get('/my-applications', fn () => view('applications.index'));
    Route::get('/my-assignments', fn () => view('assignments.index'));
    Route::get('/assignments/{id}', fn ($id) => view('assignments.show', ['assignmentId' => $id]));

    // Finance / Social
    Route::get('/wallet', fn () => view('wallet.index'));
    Route::get('/notifications', fn () => view('notifications.index'));
    Route::get('/disputes', fn () => view('disputes.index'));
    Route::get('/profile', fn () => view('profile.index'));

    // Payment results
    Route::get('/payment/success', fn () => view('payment.success'));
    Route::get('/payment/failed', fn () => view('payment.failed'));
});

Route::middleware(['auth', 'active.account', 'account_type:worker'])
    ->get('/worker/dashboard', fn () => view('dashboards.worker'));
Route::middleware(['auth', 'active.account', 'account_type:worker'])
    ->get('/dashboard/worker', fn () => view('dashboards.worker'));

Route::middleware(['auth', 'active.account', 'account_type:employer'])
    ->get('/employer/dashboard', fn () => view('dashboards.employer'));
Route::middleware(['auth', 'active.account', 'account_type:employer'])
    ->get('/dashboard/employer', fn () => view('dashboards.employer'));

Route::middleware(['auth', 'active.account', 'account_type:admin'])
    ->get('/admin', fn () => view('admin.index'));
