<?php

namespace App\Http\Controllers;

use App\Models\CookingLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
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

        return view('calendar.index', ['days' => $days]);
    }

    public function destroy(CookingLog $cookingLog): RedirectResponse
    {
        abort_if($cookingLog->dish->user_id !== Auth::id(), 403);

        $cookingLog->delete();

        return redirect()->route('calendar.index')
            ->with('status', '調理記録を取り消しました！');
    }

    public function destroyFromTodayMenu(CookingLog $cookingLog): RedirectResponse
    {
        abort_if($cookingLog->dish->user_id !== Auth::id(), 403);
        abort_unless($cookingLog->cooked_at->isToday(), 404);

        $cookingLog->delete();

        return redirect()->route('dishes.index')
            ->with('status', '今日の献立から取り消しました！');
    }
}
