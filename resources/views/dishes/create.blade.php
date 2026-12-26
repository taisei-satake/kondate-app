<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            新しい料理を登録
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <form method="POST" action="{{ route('dishes.store') }}" class="space-y-5">
                    @csrf

                    {{-- 料理名 --}}
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">
                            料理名 <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required
                               placeholder="例：豚バラ大根、鶏むね肉の照り焼き"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- カテゴリ --}}
                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700">
                            カテゴリ（任意）
                        </label>
                        <select name="category" id="category"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">選択なし</option>
                            @foreach (['肉料理', '魚料理', '麺類', '丼・ご飯もの', '野菜・副菜', '鍋・スープ', 'その他'] as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                        @error('category')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- 季節 --}}
                    <fieldset>
                        <legend class="block text-sm font-medium text-gray-700">
                            季節（任意・複数選択可）
                        </legend>
                        <p class="mt-1 text-xs text-stone-500">選択しない場合は通年の料理として登録されます。</p>
                        <div class="mt-2 flex flex-wrap gap-3">
                            @foreach (['is_spring' => '春', 'is_summer' => '夏', 'is_autumn' => '秋', 'is_winter' => '冬'] as $field => $season)
                                <label for="{{ $field }}" class="inline-flex items-center gap-2 rounded-md border border-stone-200 bg-stone-50 px-3 py-2 text-sm text-stone-700">
                                    <input type="checkbox" name="{{ $field }}" id="{{ $field }}" value="1"
                                           @checked(old($field))
                                           class="rounded border-stone-300 text-teal-700 shadow-sm focus:ring-teal-600">
                                    {{ $season }}
                                </label>
                                @error($field)
                                    <p class="basis-full text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- 参考レシピURL --}}
                    <div>
                        <label for="recipe_url" class="block text-sm font-medium text-gray-700">
                            参考レシピURL（任意）
                        </label>
                        <input type="url" name="recipe_url" id="recipe_url" value="{{ old('recipe_url') }}"
                               placeholder="https://..."
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('recipe_url')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- メモ --}}
                    <div>
                        <label for="memo" class="block text-sm font-medium text-gray-700">
                            作り方・材料メモ（任意）
                        </label>
                        <textarea name="memo" id="memo" rows="3"
                                  placeholder="例：醤油・みりん・酒を各大さじ2、弱火で15分煮込む"
                                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('memo') }}</textarea>
                        @error('memo')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- ボタン --}}
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('dishes.index') }}"
                           class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">
                            キャンセル
                        </a>
                        <button type="submit"
                                class="px-5 py-2 bg-stone-700 hover:bg-stone-800 text-white text-sm font-semibold rounded-md shadow-sm transition cursor-pointer">
                            登録する
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
