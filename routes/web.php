<?php

use App\Http\Controllers\ImageController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Landing');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('images', [ImageController::class, 'index'])->name('images.index');
    Route::get('images/create', [ImageController::class, 'create'])->name('images.create');
    Route::post('images', [ImageController::class, 'store'])->name('images.store');
    Route::delete('/logout', [SessionController::class, 'destroy'])->name('session.destroy');
});

Route::middleware(['guest'])->group(function () {
    Route::get('/sign-up', [RegistrationController::class, 'create'])->name('sign-up.create');
    Route::get('/sign-in', [SessionController::class, 'create'])->name('login');

    Route::middleware(['throttle:10,1'])->group(function () {
        Route::post('/sign-up', [RegistrationController::class, 'store'])->name('sign-up.store');
        Route::post('/sign-in', [SessionController::class, 'store'])->name('session.store');
    });
});

Route::post('/webhooks/pixelforge', [WebhookController::class, 'store'])->name('webhooks.pixelforge');
