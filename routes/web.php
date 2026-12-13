<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ControlPanelController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceSettingsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/register/send-otp', [AuthController::class, 'sendRegistrationOtp'])->name('register.otp.send');
    Route::post('/register/verify-otp', [AuthController::class, 'verifyRegistrationOtp'])->name('register.otp.verify');
    Route::post('/register/reset-otp', [AuthController::class, 'resetRegistrationOtp'])->name('register.otp.reset');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Everyone who is logged in (viewer, staff, administrator) can look at these
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'overview'])->name('dashboard');
    Route::get('/dashboard/energy', [DashboardController::class, 'energy'])->name('dashboard.energy');
    Route::get('/dashboard/schedules', [ScheduleController::class, 'index'])->name('dashboard.schedules');
    Route::get('/dashboard/activity', [DashboardController::class, 'activity'])->name('dashboard.activity');
    Route::get('/dashboard/devices', [DeviceController::class, 'index'])->name('dashboard.devices');
    Route::get('/dashboard/controls', [ControlPanelController::class, 'index'])->name('dashboard.controls');
    Route::get('/dashboard/controls/status', [ControlPanelController::class, 'status'])->name('dashboard.controls.status');
    Route::get('/dashboard/overview/status', [DashboardController::class, 'overviewStatus'])->name('dashboard.overview.status');
    Route::get('/dashboard/activity/export', [DashboardController::class, 'exportActivity'])->name('dashboard.activity.export');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Staff and administrators can change schedules and the light controls
    Route::middleware(EnsureRole::class . ':staff')->group(function () {
        Route::post('/dashboard/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::patch('/dashboard/schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::patch('/dashboard/schedules/{schedule}/toggle', [ScheduleController::class, 'toggle'])->name('schedules.toggle');
        Route::delete('/dashboard/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
        Route::patch('/dashboard/devices/{device}/settings', [DeviceSettingsController::class, 'update'])->name('devices.settings');
        Route::post('/dashboard/emergency-shutdown', [DeviceSettingsController::class, 'emergencyShutdown'])->name('dashboard.emergency-shutdown');
    });

    // Only administrators can manage users and lights
    Route::middleware(EnsureRole::class . ':admin')->group(function () {
        Route::get('/dashboard/users', [UserController::class, 'index'])->name('dashboard.users');
        Route::patch('/dashboard/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/dashboard/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::post('/dashboard/devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::patch('/dashboard/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
        Route::post('/dashboard/devices/{device}/key', [DeviceController::class, 'regenerateKey'])->name('devices.key');
        Route::delete('/dashboard/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');
    });
});
