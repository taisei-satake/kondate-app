<?php

use App\Http\Controllers\CookingLogController;
use App\Http\Controllers\DishController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/* 
現状の設計では、トップページは認証が必要な料理一覧ページにリダイレクトするため、
Route::middleware(['auth', 'verified']の外に書いても中に書いても同じ挙動になるが、
トップページの挙動を説明する上では、
Route::middleware(['auth', 'verified']の外に書く方が自然
*/
Route::get('/', function () {
    return to_route('dishes.index');
});

Route::middleware(['auth', 'verified'])->group(function () {

    Route::resource('dishes', DishController::class)->only([
        'index', 'create', 'store', 'edit', 'update', 'destroy',
    ]);

    // 調理日の記録用カスタムルート
    Route::post('/dishes/{dish}/cooking-logs', [CookingLogController::class, 'store'])
        ->name('dishes.cooking-logs.store');
    Route::resource('cooking-logs', CookingLogController::class)->only([
        'index', 'destroy',
    ]);
        
    // 標準で用意されているダッシュボードのルートを料理一覧ページにリダイレクト
    Route::get('/dashboard', function () {
        return to_route('dishes.index');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
