<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <link rel="manifest" href="/manifest.json">
        <meta name="theme-color" content="#44403c">


        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100 pb-16">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
        <footer class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200 bg-white">
            <nav class="mx-auto flex max-w-4xl items-center justify-around px-4 py-2" aria-label="フッターメニュー">
                <a href="{{ route('dishes.index') }}"
                   @if (request()->routeIs('dishes.index')) aria-current="page" @endif
                   class="rounded-md px-4 py-2 text-sm font-semibold {{ request()->routeIs('dishes.index') ? 'bg-teal-50 text-teal-800' : 'text-stone-600 hover:bg-stone-50' }}">
                    料理一覧
                </a>
                <a href="{{ route('cooking-logs.index') }}"
                   @if (request()->routeIs('cooking-logs.index')) aria-current="page" @endif
                   class="rounded-md px-4 py-2 text-sm font-semibold {{ request()->routeIs('cooking-logs.index') ? 'bg-teal-50 text-teal-800' : 'text-stone-600 hover:bg-stone-50' }}">
                    自炊カレンダー
                </a>
            </nav>
        </footer>
    </body>
</html>
