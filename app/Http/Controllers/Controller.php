<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

abstract class Controller
{
    public function index(): View
    {
        $dishes = Auth::user()->dishes()
            ->with('latestCookingLog')
            ->withMax('cookingLogs', 'cooked_at')
            ->orderByRaw('cooking_logs_max_cooked_at IS NULL DESC')
            ->orderBy('cooking_logs_max_cooked_at', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('dishes.index', compact('dishes'));
    }

    public function create(): View
    {
        return view('dishes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string','max:255'],
            'category' => ['nullable','string', 'max:50'],
            'recipe_url' => ['nullable', 'url', 'max:1000'],
            'memo' => ['nullable', 'string', 'max:2000'],
        ])

        Auth::user()->dishes()->create($validated);

        return to_route('dishes.index')
            ->with('status', "料理を登録しました！");
    }

    public function recordCooked(Dish $dish): RedirectResponse
    {
        abort_if($dish->user_id !== Auth::id(), 403);

        $dish->cookingLogs()->create([
            'cooked_at' => now()->toDateString()
        ]);

        return to_route('dishes.index')
            ->with('status', "「{$dish->name}」の調理を記録しました！")
    }
}
