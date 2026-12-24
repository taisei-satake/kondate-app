<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DishController extends Controller
{
    // 料理一覧（しばらく作っていない順）
    public function index()
    {
        $dishes = Auth::user()->dishes()
            ->with('latestCookingLog')
            ->withMax('cookingLogs', 'cooked_at')
            // 未調理（NULL）を最上位にし、その後は最終調理日が古い順（昇順）に並べる
            ->orderByRaw('cooking_logs_max_cooked_at IS NULL DESC')
            ->orderBy('cooking_logs_max_cooked_at', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('dishes.index', compact('dishes'));
    }

    // 新規登録画面
    public function create()
    {
        return view('dishes.create');
    }

    // 新規登録処理
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:50'],
            'recipe_url' => ['nullable', 'url', 'max:1000'],
            'memo' => ['nullable', 'string', 'max:2000'],
        ]);

        Auth::user()->dishes()->create($validated);

        return redirect()->route('dishes.index')
            ->with('status', '料理を登録しました！');
    }

    // 「今日作った！」ワンタップ記録処理
    public function recordCooked(Dish $dish)
    {
        // 他人の料理データを操作できないよう認可チェック
        abort_if($dish->user_id !== Auth::id(), 403);

        $dish->cookingLogs()->create([
            'cooked_at' => now()->toDateString(),
        ]);

        return redirect()->route('dishes.index')
            ->with('status', "「{$dish->name}」の調理を記録しました！");
    }
}
