<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            料理を編集
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-lg shadow-sm">
                @include('dishes.partials.form', ['dish' => $dish])

                <form method="POST" action="{{ route('dishes.destroy', $dish) }}"
                      onsubmit="return confirm('この料理と調理記録を削除します。よろしいですか？')"
                      class="mt-6 flex justify-end border-t border-stone-200 pt-4">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="cursor-pointer rounded-md bg-red-700 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-800">
                        料理を削除
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
