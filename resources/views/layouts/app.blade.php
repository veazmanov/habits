<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#030712" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ config('app.name', 'Habits') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.14.1/cdn.min.js"></script>
</head>
<body class="h-full bg-white text-gray-900 dark:bg-gray-950 dark:text-gray-100 antialiased">
    <div class="min-h-full flex flex-col">
        <nav class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
            <div class="flex items-center gap-4">
                <a href="{{ route('day.show') }}" class="font-semibold tracking-tight text-lg">Habits</a>
                @auth
                    <a href="{{ route('day.show') }}"
                       class="text-sm {{ request()->routeIs('day.show') ? 'text-gray-900 dark:text-gray-100' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100' }}">
                        Day
                    </a>
                    <a href="{{ route('overview') }}"
                       class="text-sm {{ request()->routeIs('overview') ? 'text-gray-900 dark:text-gray-100' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100' }}">
                        Overview
                    </a>
                    <a href="{{ route('habits.index') }}"
                       class="text-sm {{ request()->routeIs('habits.*') ? 'text-gray-900 dark:text-gray-100' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100' }}">
                        Habits
                    </a>
                @endauth
            </div>
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">
                        Log out
                    </button>
                </form>
            @endauth
        </nav>

        <main class="flex-1">
            @yield('content')
        </main>

    </div>
</body>
</html>
