<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\FarmerRegistryController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserManagementController;
use App\Http\Middleware\Portal;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// The login page remains viewable even when a session is already authenticated.
Route::get('/login', [AuthController::class, 'show'])->name('login');

Route::middleware('guest')->group(function () {
    Route::post('/login', [AuthController::class, 'attempt'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(Portal::class . ':any')->group(function () {
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
    Route::put('/settings/profile', [SettingsController::class, 'profile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'password'])->name('settings.password');
});

Route::prefix('farmer')->name('farmer.')->middleware(Portal::class . ':farmer')
    ->controller(FarmerController::class)->group(function () {
        Route::get('dashboard', 'dashboard')->name('dashboard');
        Route::get('plots', 'plots')->name('plots');
        Route::post('plots', 'storePlot')->name('plots.store');
        Route::get('plots/{plot}', 'showPlot')->whereNumber('plot')->name('plots.show');
        Route::post('plots/{plot}/soil-tests', 'storeSoilTest')->whereNumber('plot')->name('plots.soil-tests.store');
        Route::delete('plots/{plot}/soil-tests/{test}', 'destroySoilTest')->whereNumber(['plot', 'test'])->name('plots.soil-tests.destroy');
        Route::get('plots/{plot}/edit', 'editPlot')->whereNumber('plot')->name('plots.edit');
        Route::put('plots/{plot}', 'updatePlot')->whereNumber('plot')->name('plots.update');
        Route::delete('plots/{plot}', 'destroyPlot')->name('plots.destroy');
        Route::get('optimizer', 'optimizer')->name('optimizer');
        Route::get('reports', 'reports')->name('reports');
    });

Route::prefix('admin')->name('admin.')->middleware(Portal::class . ':admin')->group(function () {
    Route::get('dashboard', [AdminController::class, 'dashboard'])->middleware('module:dashboard')->name('dashboard');
    Route::middleware('module:users')->controller(UserManagementController::class)->group(function () {
        Route::get('users', 'index')->name('users');
        Route::get('users/create', 'create')->name('users.create');
        Route::post('users', 'store')->name('users.store');
        Route::get('users/{managedUser}', 'show')->whereNumber('managedUser')->name('users.show');
        Route::get('users/{managedUser}/edit', 'edit')->whereNumber('managedUser')->name('users.edit');
        Route::put('users/{managedUser}', 'update')->whereNumber('managedUser')->name('users.update');
        Route::delete('users/{managedUser}', 'destroy')->whereNumber('managedUser')->name('users.destroy');
    });

    Route::controller(FarmerRegistryController::class)->middleware('module:farmers')->group(function () {
        Route::get('farmers', 'index')->name('farmers');
        Route::get('farmers/export', 'export')->name('farmers.export');
        Route::get('farmers/create', 'create')->name('farmers.create');
        Route::post('farmers', 'store')->name('farmers.store');
        Route::get('farmers/{farmer}', 'show')->whereNumber('farmer')->name('farmers.show');
        Route::get('farmers/{farmer}/edit', 'edit')->whereNumber('farmer')->name('farmers.edit');
        Route::put('farmers/{farmer}', 'update')->whereNumber('farmer')->name('farmers.update');
        Route::patch('farmers/{farmer}/status', 'status')->whereNumber('farmer')->name('farmers.status');
        Route::get('farmers/{farmer}/government-id', 'viewId')->whereNumber('farmer')->name('farmers.id');
        Route::patch('farmers/{farmer}/government-id', 'reviewId')->whereNumber('farmer')->name('farmers.id.review');
        Route::delete('farmers/{farmer}', 'destroy')->whereNumber('farmer')->name('farmers.destroy');
    });

    Route::controller(AdminController::class)->group(function () {
        Route::middleware('module:crops')->group(function () {
        Route::get('crops', 'crops')->name('crops');
        Route::post('crops', 'storeCrop')->name('crops.store');
        Route::get('crops/{crop}', 'showCrop')->whereNumber('crop')->name('crops.show');
        Route::get('crops/{crop}/edit', 'editCrop')->whereNumber('crop')->name('crops.edit');
        Route::put('crops/{crop}', 'updateCrop')->whereNumber('crop')->name('crops.update');
        Route::delete('crops/{crop}', 'destroyCrop')->whereNumber('crop')->name('crops.destroy');
        Route::get('input-prices', 'inputPrices')->name('input-prices');
        Route::put('input-prices/{price}', 'updateInputPrice')->whereNumber('price')->name('input-prices.update');
        });
        Route::middleware('module:rules')->group(function () {
        Route::get('rules', 'rules')->name('rules');
        Route::patch('rules/{rule}/toggle', 'toggleRule')->whereNumber('rule')->name('rules.toggle');
        Route::post('rules/create', 'storeRule')->name('rules.store');
        Route::get('rules/{rule}', 'showRule')->whereNumber('rule')->name('rules.show');
        Route::get('rules/{rule}/edit', 'editRule')->whereNumber('rule')->name('rules.edit');
        Route::put('rules/{rule}', 'updateRule')->whereNumber('rule')->name('rules.update');
        Route::delete('rules/{rule}', 'destroyRule')->whereNumber('rule')->name('rules.destroy');
        });
        Route::middleware('module:logs')->group(function () {
        Route::get('logs', 'logs')->name('logs');
        Route::get('logs/export', 'exportLogs')->name('logs.export');
        });
    });
});
