<?php

use App\DTO\ImageDto;
use App\DTO\PaginationDto;
use App\Enums\Quality;
use App\Enums\Size;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\WebhookController;
use App\Services\ImageService;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;


Route::get('/', function () {
    return Inertia::render('Landing');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('images/create', [ImageController::class, 'create'])->name('images.create');
    Route::post('images', [ImageController::class, 'store'])->name('images.store');
    Route::delete('/logout', [SessionController::class, 'destroy'])->name('session.destroy');
});

Route::get('/sign-up', [RegistrationController::class, 'create'])->name('sign-up.create');
Route::post('/sign-up', [RegistrationController::class, 'store'])->name('sign-up.store');

Route::get('/sign-in', [SessionController::class, 'create'])->name('login');
Route::post('/sign-in', [SessionController::class, 'store'])->name('session.store');
