<?php

use App\Http\Controllers\DayController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\OverviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('day.show')
        : redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/day/{date?}', [DayController::class, 'show'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('day.show');

    Route::put('/habits/{habit}/day/{date}', [DayController::class, 'update'])
        ->where('date', '\d{4}-\d{2}-\d{2}')
        ->name('day.update');

    Route::get('/overview', OverviewController::class)->name('overview');

    Route::get('/habits', [HabitController::class, 'index'])->name('habits.index');
    Route::post('/habits', [HabitController::class, 'store'])->name('habits.store');
    Route::put('/habits/{habit}', [HabitController::class, 'update'])->name('habits.update');
    Route::post('/habits/{habit}/move/{direction}', [HabitController::class, 'move'])
        ->where('direction', 'up|down')
        ->name('habits.move');
    Route::delete('/habits/{habit}', [HabitController::class, 'destroy'])->name('habits.destroy');
});

require __DIR__.'/auth.php';
