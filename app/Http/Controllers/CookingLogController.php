<?php

namespace App\Http\Controllers;

use App\Models\CookingLog;
use App\Models\Dish;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CookingLogController extends Controller
{
    public function index(): View
    {
        $startDate = today()->subDays(7);
        $endDate = today()->addDays(7);
        $logsByDate = CookingLog::query()
            ->whereHas('dish', fn (Builder $query) => $query->where('user_id', Auth::id()))
            ->whereDate('cooked_at', '>=', $startDate->toDateString())
            ->whereDate('cooked_at', '<=', $endDate->toDateString())
            ->with('dish')
            ->orderBy('cooked_at')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (CookingLog $cookingLog): string => $cookingLog->cooked_at->toDateString());

        $days = collect();

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dateForView = $date->copy();
            $days->push([
                'date' => $dateForView,
                'cookingLogs' => $logsByDate->get($dateForView->toDateString(), collect()),
            ]);
        }

        return view('cooking-logs.index', ['days' => $days]);
    }

    public function store(Request $request, Dish $dish): RedirectResponse
    {
        // 他人の料理データを操作できないよう認可チェック
        abort_if($dish->user_id !== Auth::id(), 403);

        $validated = $request->validate([
            'cooked_at' => ['nullable', 'date'],
        ]);

        $cookedAt = $validated['cooked_at'] ?? today()->toDateString();
        $cookingLog = $dish->cookingLogs()
            ->whereDate('cooked_at', $cookedAt)
            ->first();

        if ($cookingLog === null) {
            $cookingLog = $dish->cookingLogs()->create(['cooked_at' => $cookedAt]);
        }

        $status = $cookingLog->wasRecentlyCreated
            ? "「{$dish->name}」の調理日を登録しました！"
            : "「{$dish->name}」は選択した日付ですでに登録されています。";

        return redirect()->route('dishes.index')->with('status', $status);
    }

    public function destroy(CookingLog $cookingLog): RedirectResponse
    {
        abort_if($cookingLog->dish->user_id !== Auth::id(), 403);

        $cookingLog->delete();

        return back()->with('status', '調理記録を取り消しました！');
    }
}
