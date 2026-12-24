<?php

use App\Http\Controllers\Api\V1\Admin\AdminController;
use App\Http\Controllers\Api\V1\Admin\DisputeController as AdminDisputeController;
use App\Http\Controllers\Api\V1\Admin\RewardController as AdminRewardController;
use App\Http\Controllers\Api\V1\Admin\WithdrawalController as AdminWithdrawalController;
use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AssignmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BugController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\DisputeController;
use App\Http\Controllers\Api\V1\FreelancerController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\V1\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // ------------------------------------------------------------------------
    // 1. Authentication (Public)
    // ------------------------------------------------------------------------
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:60,1');
        Route::post('/register/worker', [AuthController::class, 'registerWorker'])->middleware('throttle:60,1');
        Route::post('/register/employer', [AuthController::class, 'registerEmployer'])->middleware('throttle:60,1');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:60,1');
        Route::post('/login/worker', [AuthController::class, 'loginWorker'])->middleware('throttle:60,1');
        Route::post('/login/employer', [AuthController::class, 'loginEmployer'])->middleware('throttle:60,1');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:10,1');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');

        // Authenticated Auth Actions
        Route::middleware(['auth:sanctum', 'active.account'])->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // ------------------------------------------------------------------------
    // 2. Public Marketplace Routes
    // ------------------------------------------------------------------------
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/freelancers', [FreelancerController::class, 'index']);

    // ------------------------------------------------------------------------
    // 3. Authenticated User Routes
    // ------------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'active.account'])->group(function () {
        // Profile & Devices
        Route::get('/me', [ProfileController::class, 'me']);
        Route::patch('/me', [ProfileController::class, 'update']);
        Route::get('/me/devices', [DeviceController::class, 'index']);
        Route::post('/me/devices', [DeviceController::class, 'store']);
        Route::delete('/me/devices/{device}', [DeviceController::class, 'destroy']);

        // Projects (Mine registered before {project})
        Route::get('/projects/mine', [ProjectController::class, 'mine']);
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::get('/projects/{project}', [ProjectController::class, 'show']);
        Route::patch('/projects/{project}', [ProjectController::class, 'update']);
        Route::post('/projects/{project}/submit', [ProjectController::class, 'submit']);
        Route::post('/projects/{project}/cancel', [ProjectController::class, 'cancel']);
        Route::post('/projects/{project}/fund', [PaymentController::class, 'fund']);
        Route::get('/projects/{project}/applicants', [ProjectController::class, 'applicants']);
        Route::post('/projects/{project}/apply', [ApplicationController::class, 'apply']);

        // Applications
        Route::get('/applications/mine', [ApplicationController::class, 'mine']);
        Route::post('/applications/{application}/accept', [ApplicationController::class, 'accept']);
        Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject']);
        Route::post('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw']);

        // Testing Assignments & 14-day Workflow
        Route::get('/assignments/mine', [AssignmentController::class, 'mine']);
        Route::get('/assignments/{assignment}', [AssignmentController::class, 'show']);
        Route::post('/assignments/{assignment}/start', [AssignmentController::class, 'start']);
        Route::post('/assignments/{assignment}/days/{day}/submit', [AssignmentController::class, 'submitDay']);
        Route::post('/assignments/{assignment}/days/{day}/review', [AssignmentController::class, 'reviewDay']);
        Route::post('/assignments/{assignment}/complete', [AssignmentController::class, 'complete']);
        Route::post('/assignments/{assignment}/approve', [AssignmentController::class, 'approve']);
        Route::get('/assignments/{assignment}/bugs', [AssignmentController::class, 'bugs']);
        Route::post('/assignments/{assignment}/bugs', [AssignmentController::class, 'storeBug']);
        Route::post('/bugs/{bug}/review', [BugController::class, 'review']);

        // Wallet & Withdrawals
        Route::get('/wallet', [WalletController::class, 'show']);
        Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
        Route::post('/withdrawals', [WithdrawalController::class, 'store']);
        Route::get('/withdrawals/mine', [WithdrawalController::class, 'mine']);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

        // Reviews & Disputes
        Route::post('/reviews', [ReviewController::class, 'store']);
        Route::post('/disputes', [DisputeController::class, 'store']);
        Route::get('/disputes/mine', [DisputeController::class, 'mine']);

        // --------------------------------------------------------------------
        // 4. Admin & Finance Operations
        // --------------------------------------------------------------------
        Route::prefix('admin')->group(function () {
            // General Admin
            Route::middleware('admin')->group(function () {
                Route::get('/stats', [AdminController::class, 'stats']);
                Route::get('/projects', [AdminController::class, 'projects']);
                Route::post('/projects/{project}/approve', [AdminController::class, 'approveProject']);
                Route::get('/users', [AdminController::class, 'users']);
                Route::post('/users/{user}/suspend', [AdminController::class, 'suspendUser']);
                Route::get('/audit-logs', [AdminController::class, 'auditLogs']);
                Route::get('/disputes', [AdminDisputeController::class, 'index']);
                Route::post('/disputes/{dispute}/resolve', [AdminDisputeController::class, 'resolve']);
            });

            // Finance Operations (Admin or Finance role)
            Route::middleware('finance')->group(function () {
                Route::get('/rewards', [AdminRewardController::class, 'index']);
                Route::post('/rewards/{reward}/release', [AdminRewardController::class, 'release']);
                Route::get('/withdrawals', [AdminWithdrawalController::class, 'index']);
                Route::post('/withdrawals/{withdrawal}/process', [AdminWithdrawalController::class, 'process']);
            });
        });
    });

    // ------------------------------------------------------------------------
    // 5. SSLCommerz Webhooks (Public & Signed)
    // ------------------------------------------------------------------------
    Route::prefix('webhooks/sslcommerz')->group(function () {
        Route::match(['get', 'post'], '/success', [PaymentController::class, 'webhookSuccess']);
        Route::match(['get', 'post'], '/fail', [PaymentController::class, 'webhookFail']);
        Route::match(['get', 'post'], '/cancel', [PaymentController::class, 'webhookCancel']);
        Route::post('/ipn', [PaymentController::class, 'webhookIpn']);
        Route::post('/', [PaymentController::class, 'webhookSuccess']);
    });
});
