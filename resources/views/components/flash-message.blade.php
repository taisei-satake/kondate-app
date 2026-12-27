@if (session('status'))
    <div
        x-data="{ show: false }"
        x-init="$nextTick(() => { show = true; setTimeout(() => show = false, 3000) })"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="-translate-y-full opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="-translate-y-full opacity-0"
        class="fixed inset-x-0 top-0 z-50 flex min-h-16 items-center justify-center border-b border-green-300 bg-green-100 px-4 py-3 text-center text-green-800 shadow-sm"
        role="status"
        aria-live="polite"
    >
        {{ session('status') }}
    </div>
@endif
