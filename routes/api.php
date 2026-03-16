<?php

use App\Http\Controllers\Api\Admin\AuditLogController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\SessionController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\PasswordController;
use App\Http\Controllers\Api\Auth\ProfileController;
use App\Http\Controllers\Api\Auth\ResetPasswordController;
use App\Http\Controllers\Api\AttendanceController as ApiAttendanceController;
use App\Http\Controllers\Api\EventController as ApiEventController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| These routes are loaded by the RouteServiceProvider and assigned to the
| "api" middleware group. All routes have the "api" prefix and return JSON.
|
*/

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('/login', [LoginController::class, 'login']);
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLink']);
    Route::post('/reset-password', [ResetPasswordController::class, 'reset']);
});

// Protected routes
Route::middleware(['auth.spbe'])->group(function () {
    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::get('/me', [ProfileController::class, 'me']);
        Route::put('/me', [ProfileController::class, 'update']);
        Route::put('/password', [PasswordController::class, 'update']);
        Route::post('/logout', [LogoutController::class, 'logout']);
        Route::post('/logout-all', [LogoutController::class, 'logoutAll']);
    });

    // Attendance API routes
    Route::prefix('attendance')->name('api.attendance.')->group(function () {
        Route::post('/check-in', [ApiAttendanceController::class, 'checkIn'])->name('check-in');
        Route::post('/check-out', [ApiAttendanceController::class, 'checkOut'])->name('check-out');
        Route::get('/status', [ApiAttendanceController::class, 'status'])->name('status');
        Route::get('/history', [ApiAttendanceController::class, 'history'])->name('history');
    });

    // Event API routes
    Route::prefix('events')->name('api.events.')->group(function () {
        Route::get('/', [ApiEventController::class, 'index'])->name('index');
        Route::post('/', [ApiEventController::class, 'store'])->name('store');
        Route::get('/{event}', [ApiEventController::class, 'show'])->name('show');
        Route::put('/{event}', [ApiEventController::class, 'update'])->name('update');
        Route::post('/{event}/publish', [ApiEventController::class, 'publish'])->name('publish');
        Route::post('/{event}/start', [ApiEventController::class, 'start'])->name('start');
        Route::post('/{event}/complete', [ApiEventController::class, 'complete'])->name('complete');
        Route::post('/{event}/cancel', [ApiEventController::class, 'cancel'])->name('cancel');
        Route::post('/{event}/attend', [ApiEventController::class, 'attend'])->name('attend');
        Route::get('/{event}/attendance', [ApiEventController::class, 'attendance'])->name('attendance');
        Route::get('/{event}/stats', [ApiEventController::class, 'stats'])->name('stats');
    });

    // Pegawai routes
    Route::middleware(['auth.pegawai'])->group(function () {
        // Routes accessible by pegawai
        // These will be defined in specific feature modules
    });

    // Admin routes
    Route::middleware(['auth.admin'])->prefix('admin')->group(function () {
        // User management
        Route::apiResource('users', UserController::class);
        Route::put('users/{user}/password', [UserController::class, 'resetPassword']);
        Route::put('users/{user}/role', [UserController::class, 'changeRole']);
        Route::put('users/{user}/restore', [UserController::class, 'restore']);
        Route::delete('users/{user}/force', [UserController::class, 'forceDelete']);

        // Role and permission management
        Route::apiResource('roles', RoleController::class);
        Route::get('roles/{role}/permissions', [RoleController::class, 'permissions']);
        Route::post('roles/{role}/permissions', [RoleController::class, 'assignPermissions']);
        Route::delete('roles/{role}/permissions/{permission}', [RoleController::class, 'removePermission']);
        Route::get('permissions', [RoleController::class, 'allPermissions']);

        // Session management
        Route::get('sessions', [SessionController::class, 'index']);
        Route::get('sessions/{session}', [SessionController::class, 'show']);
        Route::delete('sessions/{session}', [SessionController::class, 'destroy']);
        Route::delete('users/{user}/sessions', [SessionController::class, 'destroyAllForUser']);

        // Audit logs
        Route::get('audit-logs', [AuditLogController::class, 'index']);
        Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show']);
        Route::get('audit-logs/user/{user}', [AuditLogController::class, 'forUser']);
        Route::get('audit-logs/login-attempts', [AuditLogController::class, 'loginAttempts']);
    });
});
