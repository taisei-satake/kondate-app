<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                料理リスト（しばらく作っていない順）
            </h2>
            <a href="{{ route('dishes.create') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                ＋ 料理を追加
            </a>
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

            @if ($dishes->isEmpty())
                <div class="bg-white p-8 rounded-lg shadow-sm text-center text-gray-500">
                    <p class="mb-4">まだ料理が登録されていません。</p>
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
                                    @else
                                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-stone-100 text-stone-700 border border-stone-200">
                                            最終調理：{{ $dish->days_since_last_cooked }}日前
                                        </span>
                                    @endif

                                    {{-- カテゴリ --}}
                                    @if ($dish->category)
                                        <span class="px-2 py-0.5 text-xs rounded bg-gray-100 text-gray-600">
                                            {{ $dish->category }}
                                        </span>
                                    @endif
                                </div>

                                {{-- 料理名 --}}
                                <h3 class="text-lg font-bold text-gray-900">
                                    {{ $dish->name }}
                                </h3>

                                {{-- メモ・レシピURL --}}
                                @if ($dish->memo)
                                    <p class="text-sm text-gray-600 whitespace-pre-line">{{ $dish->memo }}</p>
                                @endif

                                @if ($dish->recipe_url)
                                    <div>
                                        <a href="{{ $dish->recipe_url }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center text-xs text-indigo-600 hover:underline">
                                            参考レシピを見る ↗
                                        </a>
                                    </div>
                                @endif
                            </div>

                            {{-- ワンタップ記録ボタン --}}
                            <div class="shrink-0">
                                <form method="POST" action="{{ route('dishes.cooked', $dish) }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full sm:w-auto px-4 py-2.5 bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold rounded-lg shadow-sm transition cursor-pointer">
                                        🍳 今日作った！
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
