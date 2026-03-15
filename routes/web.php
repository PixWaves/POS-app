<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\SuperAdmin\BusinessController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\BusinessProfileController;
use App\Http\Controllers\Admin\InventoryItemController;

Route::get('/test-mail', function () {
    Mail::raw('Test mail from NextGen Pro', function ($message) {
        $message->from('support@pixiecrm.in', 'NextGen Pro')
                ->to('pixwaves@gmail.com')
                ->subject('Test Mail');
    });

    return 'Mail sent';
});


// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

// Logout
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Email Verification Notice
Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

// Email Verification Handler
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect()->route('dashboard')->with('success', 'Email verified successfully.');
})->middleware(['auth', 'signed'])->name('verification.verify');

// Resend Verification Mail
Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();

    return back()->with('success', 'Verification link sent again.');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// Common authenticated entry
Route::middleware(['auth', 'verified', 'active.user', 'business.context'])->group(function () {
          Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
          Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
          Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
          Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
          Route::put('/profile/business', [ProfileController::class, 'updateBusiness'])
            ->middleware('role:Admin')
            ->name('profile.business.update');
});

// Super Admin only
Route::prefix('super-admin')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Super Admin'])
    ->name('super-admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'superAdmin'])->name('dashboard');
        Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
Route::get('/businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');

        });

// Admin only
Route::prefix('admin')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Admin'])
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('/business-profile', [BusinessProfileController::class, 'edit'])->name('business.profile');
        Route::put('/business-profile', [BusinessProfileController::class, 'update'])->name('business.profile.update');
        });

// Billing only
Route::prefix('billing')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Billing'])
    ->name('billing.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'billing'])->name('dashboard');
    });

    Route::prefix('inventory')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Admin|Store Manager'])
    ->name('inventory.')
    ->group(function () {
        Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
        Route::get('/items/create', [InventoryItemController::class, 'create'])->name('items.create');
        Route::post('/items', [InventoryItemController::class, 'store'])->name('items.store');
        Route::get('/items/{item}/edit', [InventoryItemController::class, 'edit'])->name('items.edit');
        Route::put('/items/{item}', [InventoryItemController::class, 'update'])->name('items.update');
    });
