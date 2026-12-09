<?php

use App\Http\Controllers\AdminApiSessionController;
use App\Http\Controllers\AdminController;
use App\Http\Middleware\AuthenticateAdminApi;
use App\Models\Car;
use App\Models\TuningPart;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/cars', fn () => Car::with('model.brand')->where('is_demo', false)->orderBy('id')->paginate(25));
    Route::get('/cars/{car}', fn (Car $car) => $car->load('model.brand'));
    Route::get('/parts', fn () => TuningPart::with('category')->where('is_demo', false)->orderBy('id')->paginate(25));
    Route::get('/parts/{part}', fn (TuningPart $part) => $part->load('category'));
});

Route::post('/admin/session', [AdminApiSessionController::class, 'store'])->middleware('throttle:5,1');
Route::prefix('admin')->middleware([AuthenticateAdminApi::class, 'throttle:60,1'])->group(function (): void {
    Route::delete('/session', [AdminApiSessionController::class, 'destroy']);
    Route::get('/{type}', [AdminController::class, 'apiIndex']);
    Route::post('/{type}', [AdminController::class, 'save']);
    Route::put('/{type}/{record}', [AdminController::class, 'save'])->whereNumber('record');
    Route::delete('/{type}/{record}', [AdminController::class, 'destroy'])->whereNumber('record');
});
