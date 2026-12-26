<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DishController extends Controller
{
    // 料理一覧（しばらく作っていない順）
    public function index(Request $request): View
    {
        $subQuery = 'SELECT MAX(cooked_at) FROM cooking_logs WHERE cooking_logs.dish_id = dishes.id';

        $dishesQuery = Auth::user()->dishes();

        if (! $request->boolean('all')) {
            $season = match (now()->month) {
                3, 4, 5 => 'is_spring',
                6, 7, 8 => 'is_summer',
                9, 10, 11 => 'is_autumn',
                default => 'is_winter',
            };

            $dishesQuery->where(function ($query) use ($season) {
                $query->where($season, true)
                    ->orWhere(function ($query) {
                        $query->where('is_spring', false)
                            ->where('is_summer', false)
                            ->where('is_autumn', false)
                            ->where('is_winter', false);
                    });
            });
        }

        $dishes = $dishesQuery
            ->with('latestCookingLog')
            ->withMax('cookingLogs', 'cooked_at')
            ->orderByRaw("CASE WHEN ({$subQuery}) IS NULL THEN 0 ELSE 1 END ASC")
            ->orderByRaw("({$subQuery}) ASC")
            ->orderBy('created_at', 'desc')
            ->get();

        return view('dishes.index', [
            'dishes' => $dishes,
            'showAllDishes' => $request->boolean('all'),
        ]);
    }

    // 新規登録画面
    public function create(): View
    {
        return view('dishes.create');
    }

    // 新規登録処理
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:50'],
            'recipe_url' => ['nullable', 'url', 'max:1000'],
            'memo' => ['nullable', 'string', 'max:2000'],
            'is_spring' => ['sometimes', 'boolean'],
            'is_summer' => ['sometimes', 'boolean'],
            'is_autumn' => ['sometimes', 'boolean'],
            'is_winter' => ['sometimes', 'boolean'],
        ]);

        $validated += array_fill_keys(
            ['is_spring', 'is_summer', 'is_autumn', 'is_winter'],
            false,
        );

        Auth::user()->dishes()->create($validated);

        return redirect()->route('dishes.index')
            ->with('status', '料理を登録しました！');
    }

    // 「今日作った！」ワンタップ記録処理
    public function recordCooked(Request $request, Dish $dish): RedirectResponse
    {
        // 他人の料理データを操作できないよう認可チェック
        abort_if($dish->user_id !== Auth::id(), 403);

        $validated = $request->validate([
            'cooked_at' => ['nullable', 'date'],
        ]);

        $dish->cookingLogs()->create([
            'cooked_at' => $validated['cooked_at'] ?? now()->toDateString(),
        ]);

        return redirect()->route('dishes.index')
            ->with('status', "「{$dish->name}」の調理を記録しました！");
    }
}
