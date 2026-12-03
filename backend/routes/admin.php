<?php
use App\Http\Controllers\AdminPreviewController;
use App\Http\Controllers\AdminLiveController;
use App\Http\Controllers\CommunicationController;
use App\Http\Middleware\LocalAdminPreview;
use Illuminate\Support\Facades\Route;
Route::prefix('admin')->name('admin.')->middleware(LocalAdminPreview::class)->group(function () {
    Route::get('/login', [AdminPreviewController::class, 'login'])->name('login');
    Route::post('/login', [AdminPreviewController::class, 'authenticate'])->middleware('throttle:5,1')->name('authenticate');
    Route::post('/logout', [AdminPreviewController::class, 'logout'])->name('logout');
    Route::get('/products/new', [AdminLiveController::class,'productForm'])->name('product.new');
    Route::get('/products/{id}/edit', [AdminLiveController::class,'productForm'])->name('product.edit');
    Route::post('/products', [AdminLiveController::class,'saveProduct'])->name('product.create');
    Route::post('/products/{id}', [AdminLiveController::class,'saveProduct'])->name('product.update');
    Route::post('/categories', [AdminLiveController::class,'saveCategory'])->name('category.create');
    Route::post('/categories/{id}', [AdminLiveController::class,'saveCategory'])->name('category.update');
    Route::post('/orders/{id}/status', [AdminLiveController::class,'updateOrder'])->whereUuid('id')->name('order.status');
    Route::post('/settings', [AdminLiveController::class,'saveSettings'])->name('settings.save');
    Route::get('/order-alerts',[CommunicationController::class,'alerts'])->name('alerts');
    Route::get('/orders/{id}/receipt',[CommunicationController::class,'receipt'])->whereUuid('id')->name('receipt');
    Route::get('/{section?}', [AdminLiveController::class, 'show'])->where('section', 'dashboard|orders|kitchen|history|products|categories|customers|reports|settings|staff|marketing')->name('show');
});
