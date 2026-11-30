<?php

use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\CreditPurchaseController;
use App\Http\Controllers\GenerationController;
use App\Http\Controllers\GenerationEstimateController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', 'generations')->name('dashboard');

    Route::get('generations', [GenerationController::class, 'index'])->name('generations.index');
    Route::post('generations', [GenerationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('generations.store');
    Route::post('generations/estimate', GenerationEstimateController::class)->name('generations.estimate');

    Route::get('admin/report', AdminReportController::class)
        ->middleware('can:viewAdminReport')
        ->name('admin.report');

    Route::post('credit-purchases', [CreditPurchaseController::class, 'store'])->name('credit-purchases.store');
});

require __DIR__.'/settings.php';
