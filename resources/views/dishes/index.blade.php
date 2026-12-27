<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <h2 class="font-semibold text-lg text-gray-800 leading-tight sm:text-xl">
                料理リスト（しばらく作っていない順）
            </h2>
            <div class="flex w-full flex-col gap-2 sm:flex-row lg:w-auto">
                <a href="{{ route('dishes.index', $showAllDishes ? [] : ['all' => 1]) }}"
                   class="inline-flex w-full items-center justify-center whitespace-nowrap rounded-md border border-stone-300 bg-stone-50 px-3 py-2 text-xs font-semibold text-stone-700 transition hover:bg-stone-100 sm:w-auto">
                    {{ $showAllDishes ? '現在の季節に絞る' : '季節外も含めてすべて表示' }}
                </a>
                <a href="{{ route('dishes.create') }}"
                   class="inline-flex w-full items-center justify-center whitespace-nowrap rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-indigo-700 sm:w-auto">
                    ＋ 料理を追加
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- 完了メッセージ（フラッシュメッセージ） --}}
            @if (session('status'))
                <div class="p-4 bg-green-100 border border-green-300 text-green-800 rounded-lg shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            <section aria-labelledby="todays-menu-heading" class="rounded-lg border border-gray-100 bg-white p-5 shadow-sm">
                <h3 id="todays-menu-heading" class="mb-2 flex items-center justify-between text-lg font-bold text-gray-900">
                    今日の献立
                    <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-800">{{ $todaysMenu->count() }}品</span>
                </h3>
                @forelse ($todaysMenu as $cookingLog)
                    <div class="flex items-start justify-between gap-3 border-t border-gray-100 py-3 first:border-t-0 first:pt-0 last:pb-0">
                        <div class="min-w-0 flex-1">
                            @if ($cookingLog->dish->memo || $cookingLog->dish->recipe_url)
                                <details>
                                    <summary class="cursor-pointer font-semibold text-gray-900">
                                        {{ $cookingLog->dish->name }}
                                    </summary>
                                    <div class="space-y-2 pt-2">
                                        @if ($cookingLog->dish->memo)
                                            <p class="whitespace-pre-line text-sm text-gray-600">{{ $cookingLog->dish->memo }}</p>
                                        @endif
                                        @if ($cookingLog->dish->recipe_url)
                                            <a href="{{ $cookingLog->dish->recipe_url }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center text-xs text-indigo-600 hover:underline">
                                                参考レシピを見る ↗
                                            </a>
                                        @endif
                                    </div>
                                </details>
                            @else
                                <p class="font-semibold text-gray-900">{{ $cookingLog->dish->name }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('dishes.today-menu.destroy', $cookingLog) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    aria-label="{{ $cookingLog->dish->name }}を今日の献立から取り消す"
                                    class="shrink-0 rounded-md border border-red-200 px-2 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                取り消す
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">今日の献立はまだ登録されていません。</p>
                @endforelse
            </section>

            @if ($dishes->isEmpty())
                <div class="bg-white p-8 rounded-lg shadow-sm text-center text-gray-500">
                    <p class="mb-4">
                        {{ $showAllDishes ? 'まだ料理が登録されていません。' : '現在の季節に合う料理がありません。' }}
                    </p>
                    <a href="{{ route('dishes.create') }}" class="text-indigo-600 hover:underline font-medium">
                        最初の料理を登録する →
                    </a>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($dishes as $dish)
                        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    {{-- 経過日数バッジ --}}
                                    @if (is_null($dish->days_since_last_cooked))
                                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-800 border border-amber-200">
                                            まだ作っていません
                                        </span>
                                    @elseif ($dish->days_since_last_cooked === 0)
                                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-teal-50 text-teal-800 border border-teal-200">
                                            今日作りました
                                        </span>
                                    @elseif ($dish->days_since_last_cooked < 0)
                                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-50 text-sky-800 border border-sky-200">
                                            調理：{{ abs($dish->days_since_last_cooked) }}日後
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-stone-100 text-stone-700 border border-stone-200">
                                            調理：{{ $dish->days_since_last_cooked }}日前
                                        </span>
                                    @endif

                                    {{-- カテゴリ --}}
                                    @if ($dish->category)
                                        <span class="px-2 py-0.5 text-xs rounded bg-gray-100 text-gray-600">
                                            {{ $dish->category }}
                                        </span>
                                    @endif

                                    @php
                                        $seasons = collect([
                                            '春' => $dish->is_spring,
                                            '夏' => $dish->is_summer,
                                            '秋' => $dish->is_autumn,
                                            '冬' => $dish->is_winter,
                                        ])->filter()->keys();
                                    @endphp
                                    <span class="px-2 py-0.5 text-xs rounded bg-teal-50 text-teal-800 border border-teal-200">
                                        {{ $seasons->isEmpty() ? '通年' : $seasons->join('・') }}
                                    </span>
                                </div>

                                {{-- 料理名 --}}
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-3">
                                    <h3 class="text-lg font-bold text-gray-900">
                                        {{ $dish->name }}
                                    </h3>
                                    <a href="{{ route('dishes.edit', $dish) }}"
                                       class="text-sm font-medium text-indigo-600 hover:underline">
                                        編集
                                    </a>
                                    </div>
                                    @if (in_array($dish->id, $todaysMenuDishIds, true))
                                        <span class="rounded-md bg-teal-50 px-3 py-2 text-xs font-semibold text-teal-800">
                                            献立に追加済み
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('dishes.today-menu.store', $dish) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="shrink-0 rounded-md border border-teal-700 px-3 py-2 text-xs font-semibold text-teal-800 transition hover:bg-teal-50">
                                                ＋ 献立に追加
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            {{-- 調理記録 --}}
                            <div class="shrink-0 space-y-2">
                                <form method="POST" action="{{ route('dishes.cooked', $dish) }}" class="flex items-center gap-2">
                                    @csrf
                                    <label for="cooked_at_{{ $dish->id }}" class="sr-only">{{ $dish->name }}の調理日</label>
                                    <input type="date" name="cooked_at" id="cooked_at_{{ $dish->id }}"
                                           value="{{ old('cooked_at', now()->toDateString()) }}"
                                           class="min-w-0 rounded-md border-stone-300 text-sm text-stone-700 shadow-sm focus:border-teal-600 focus:ring-teal-600">
                                    <button type="submit"
                                            class="shrink-0 rounded-md border border-teal-700 px-3 py-2 text-sm font-semibold text-teal-800 transition hover:bg-teal-50">
                                        日付を登録
                                    </button>
                                </form>
                                @error('cooked_at')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
