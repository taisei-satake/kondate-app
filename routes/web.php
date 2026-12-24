<?php

use App\Http\Controllers\DishController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dishes.index');
});

Route::middleware(['auth', 'verified'])->group(function () {

    Route::resource('dishes', DishController::class)->only(['index', 'create', 'store']);

    // 「今日作った！」の記録用カスタムルート
    Route::post('/dishes/{dish}/cooked', [DishController::class, 'recordCooked'])->name('dishes.cooked');

    Route::get('/dashboard', function () {
        return to_route('dishes.index');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
