<?php

namespace App\Http\Controllers;

use App\Models\CookingLog;
use App\Models\Dish;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DishController extends Controller
{
    // 料理一覧（しばらく作っていない順）
    public function index(Request $request): View
    {
        $subQuery = 'SELECT MAX(cooked_at) FROM cooking_logs WHERE cooking_logs.dish_id = dishes.id';

        /** @var User $user */
        $user = Auth::user();
        $dishesQuery = $user->dishes();

        if (! $request->boolean('all')) {
            $dishesQuery->currentSeason();
        }

        $dishes = $dishesQuery
            ->with('latestCookingLog')
            ->withMax('cookingLogs', 'cooked_at')
            ->orderByRaw("CASE WHEN ({$subQuery}) IS NULL THEN 0 ELSE 1 END ASC")
            ->orderByRaw("({$subQuery}) ASC")
            ->orderBy('created_at', 'desc')
            ->get();

        $todaysMenu = CookingLog::query()
            ->whereHas('dish', fn (Builder $query) => $query->where('user_id', $user->id))
            ->where('cooked_at', today()->toDateString())
            ->with('dish')
            ->orderBy('id')
            ->get();
        $todaysMenuDishIds = $todaysMenu->pluck('dish_id')->all();

        return view('dishes.index', [
            'dishes' => $dishes,
            'showAllDishes' => $request->boolean('all'),
            'todaysMenu' => $todaysMenu,
            'todaysMenuDishIds' => $todaysMenuDishIds,
        ]);
    }

    // 新規登録画面
    public function create(): View
    {
        return view('dishes.create');
    }

    public function edit(Dish $dish): View
    {
        abort_if($dish->user_id !== Auth::id(), 403);

        return view('dishes.edit', ['dish' => $dish]);
    }

    // 新規登録処理
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $user->dishes()->create($this->validatedDishAttributes($request));

        return redirect()->route('dishes.index')
            ->with('status', '料理を登録しました！');
    }

    public function update(Request $request, Dish $dish): RedirectResponse
    {
        abort_if($dish->user_id !== Auth::id(), 403);

        $dish->update($this->validatedDishAttributes($request));

        return redirect()->route('dishes.index')
            ->with('status', '料理を更新しました！');
    }

    public function addToTodayMenu(Dish $dish): RedirectResponse
    {
        abort_if($dish->user_id !== Auth::id(), 403);

        $cookingLog = $dish->cookingLogs()->firstOrCreate([
            'cooked_at' => today()->toDateString(),
        ]);

        $status = $cookingLog->wasRecentlyCreated
            ? "「{$dish->name}」を今日の献立に追加しました！"
            : "「{$dish->name}」は今日の献立に登録済みです。";

        return redirect()->route('dishes.index')->with('status', $status);
    }

    // 調理日の記録処理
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

    /**
     * @return array{
     *     name: string,
     *     category?: string|null,
     *     recipe_url?: string|null,
     *     memo?: string|null,
     *     is_spring?: bool|string,
     *     is_summer?: bool|string,
     *     is_autumn?: bool|string,
     *     is_winter?: bool|string
     * }
     */
    private function validatedDishAttributes(Request $request): array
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

        return $validated + array_fill_keys(
            ['is_spring', 'is_summer', 'is_autumn', 'is_winter'],
            false,
        );
    }
}
