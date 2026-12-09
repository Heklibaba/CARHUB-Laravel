<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuildController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\GarageController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\ShopFinderController;
use App\Http\Controllers\WorkshopController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/cars', [CatalogController::class, 'index'])->name('cars.index');
Route::get('/cars/{car}', [CatalogController::class, 'show'])->name('cars.show');
Route::get('/parts', [CatalogController::class, 'parts'])->name('parts.index');
Route::get('/shops', ShopFinderController::class)->middleware('throttle:20,1')->name('shops.index');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:login')->name('login.store');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->scopeBindings()->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::put('/profile', [AuthController::class, 'update'])->name('profile.update');
    Route::get('/garage', [GarageController::class, 'index'])->name('garage.index');
    Route::get('/workshop', [WorkshopController::class, 'select'])->name('workshop.select');
    Route::get('/garage/create', [GarageController::class, 'create'])->name('garage.create');
    Route::post('/garage', [GarageController::class, 'store'])->name('garage.store');
    Route::get('/garage/{garageCar}', [GarageController::class, 'show'])->name('garage.show');
    Route::put('/garage/{garageCar}', [GarageController::class, 'update'])->name('garage.update');
    Route::delete('/garage/{garageCar}', [GarageController::class, 'destroy'])->name('garage.destroy');
    Route::get('/garage/{garageCar}/tuning', [WorkshopController::class, 'index'])->name('workshop.index');
    Route::post('/garage/{garageCar}/configurations', [WorkshopController::class, 'store'])->name('configurations.store');
    Route::delete('/garage/{garageCar}/configurations/{configuration}', [WorkshopController::class, 'destroy'])->name('configurations.destroy');
    Route::get('/garage/{garageCar}/build', [BuildController::class, 'index'])->name('build.index');
    Route::post('/garage/{garageCar}/build', [BuildController::class, 'store'])->name('build.store');
    Route::post('/garage/{garageCar}/build/{buildPart}', [BuildController::class, 'event'])->name('build.event');
    Route::post('/garage/{garageCar}/images', [ImageController::class, 'store'])->name('images.store');
    Route::get('/garage/{garageCar}/images/{image}', [ImageController::class, 'show'])->name('images.show');
    Route::put('/garage/{garageCar}/images/{image}', [ImageController::class, 'update'])->name('images.update');
    Route::put('/garage/{garageCar}/images/{image}/cover', [ImageController::class, 'cover'])->name('images.cover');
    Route::delete('/garage/{garageCar}/images/{image}', [ImageController::class, 'destroy'])->name('images.destroy');
    Route::get('/admin/{type?}', [AdminController::class, 'index'])->name('admin.index');
    Route::post('/admin/{type}', [AdminController::class, 'save'])->name('admin.store');
    Route::put('/admin/{type}/{record}', [AdminController::class, 'save'])->name('admin.update');
    Route::delete('/admin/{type}/{record}', [AdminController::class, 'destroy'])->name('admin.destroy');
});
