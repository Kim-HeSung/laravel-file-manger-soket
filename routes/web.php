<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use App\Http\Controllers\FileRecordController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ファイル管理
Route::prefix('files')->name('files.')->group(function () {
    Route::get('/', [FileRecordController::class, 'index'])->name('index');
    Route::get('/create', [FileRecordController::class, 'create'])->name('create');
    Route::post('/', [FileRecordController::class, 'store'])->name('store');
    Route::get('/{no}/edit', [FileRecordController::class, 'edit'])->name('edit');
    Route::put('/{no}', [FileRecordController::class, 'update'])->name('update');
    Route::delete('/{no}', [FileRecordController::class, 'destroy'])->name('destroy');
});

require __DIR__.'/auth.php';
