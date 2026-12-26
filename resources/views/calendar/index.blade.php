<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            自炊カレンダー
        </h2>
        <p class="mt-1 text-sm text-stone-600">過去1週間から今後1週間までの記録・予定</p>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-3">
            @if (session('status'))
                <div class="p-4 bg-green-100 border border-green-300 text-green-800 rounded-lg shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            @php($weekdays = ['日', '月', '火', '水', '木', '金', '土'])
            @foreach ($days as $day)
                <section class="flex items-start gap-4 rounded-lg border border-gray-100 bg-white p-4 shadow-sm">
                    <time datetime="{{ $day['date']->toDateString() }}"
                          class="w-28 shrink-0 text-sm font-semibold text-stone-700">
                        {{ $day['date']->format('Y/m/d') }}（{{ $weekdays[$day['date']->dayOfWeek] }}）
                        @if ($day['date']->isToday())
                            <span class="block text-xs text-teal-700">今日</span>
                        @endif
                    </time>

                    <div class="min-w-0 flex-1 space-y-2">
                        @forelse ($day['cookingLogs'] as $cookingLog)
                            <div class="flex items-center justify-between gap-3">
                                <span class="min-w-0 truncate text-sm text-gray-900">{{ $cookingLog->dish->name }}</span>
                                <form method="POST" action="{{ route('dishes.cooking-logs.destroy', $cookingLog) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="{{ $cookingLog->dish->name }}の調理記録を取り消す"
                                            class="shrink-0 rounded-md border border-red-200 px-2 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-50">
                                        取り消す
                                    </button>
                                </form>
                            </div>
                        @empty
                            <p class="text-sm text-stone-400">記録なし</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-app-layout>
