<?php

use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobilePriceLabelController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->name('api.mobile.')->group(function () {
    Route::post('/login', [MobileAuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [MobileAuthController::class, 'logout'])->name('logout');
        Route::get('/price-labels', [MobilePriceLabelController::class, 'index'])->name('price-labels.index');
        Route::get('/price-labels/{priceLabel}', [MobilePriceLabelController::class, 'show'])->name('price-labels.show');
        Route::get('/price-labels/{priceLabel}/image', [MobilePriceLabelController::class, 'image'])->name('price-labels.image');
        Route::post('/price-labels/{priceLabel}/printed', [MobilePriceLabelController::class, 'markPrinted'])->name('price-labels.printed');
    });
});
