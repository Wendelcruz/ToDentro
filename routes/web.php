<?php

use App\Http\Controllers\AsaasWebhookController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::post('webhook/asaas', AsaasWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhook.asaas');

if (config('todentro.prelaunch')) {
    Route::get('/', fn () => Inertia::render('ComingSoon'))->name('home');

    return;
}

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
