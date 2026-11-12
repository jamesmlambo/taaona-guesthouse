<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GuesthouseController;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [GuesthouseController::class, 'index'])->name('dashboard');
    Route::post('guesthouse', [GuesthouseController::class, 'profile'])->name('guesthouse.save');
    Route::post('documents', [GuesthouseController::class, 'store'])->name('documents.store');
    Route::put('documents/{document}', [GuesthouseController::class, 'update'])->name('documents.update');
});

require __DIR__.'/settings.php';
