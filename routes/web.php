<?php

use App\Http\Controllers\CookingLogController;
use App\Http\Controllers\DishController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dishes.index');
});

Route::middleware(['auth', 'verified'])->group(function () {

    Route::resource('dishes', DishController::class)->only([
        'index', 'create', 'store', 'edit', 'update',
    ]);

    // 調理日の記録用カスタムルート
    Route::post('/dishes/{dish}/cooked', [DishController::class, 'recordCooked'])->name('dishes.cooked');
    Route::post('/dishes/{dish}/today-menu', [DishController::class, 'addToTodayMenu'])
        ->name('dishes.today-menu.store');
    Route::get('/calendar', [CookingLogController::class, 'index'])->name('calendar.index');
    Route::delete('/cooking-logs/{cookingLog}', [CookingLogController::class, 'destroy'])
        ->name('dishes.cooking-logs.destroy');
    Route::delete('/today-menu/{cookingLog}', [CookingLogController::class, 'destroyFromTodayMenu'])
        ->name('dishes.today-menu.destroy');

    Route::get('/dashboard', function () {
        return to_route('dishes.index');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
