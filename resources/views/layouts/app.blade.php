<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Dashboard' }} - {{ config('app.name', 'CSPortfolio') }}</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (() => {
            const old = localStorage.getItem('theme');
            if (old === 'light' || old === 'dark') {
                localStorage.setItem('flux.appearance', old);
                localStorage.removeItem('theme');
            }
            const theme = localStorage.getItem('flux.appearance') || 'system';
            document.documentElement.classList.toggle('dark', theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches));
        })();
    </script>
</head>
<body class="min-h-screen bg-zinc-50 font-sans text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
    <header class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
        <nav class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-sm font-bold">
                <img src="{{ asset('images/logo.png') }}" alt="" class="size-8 lg:size-12 shrink-0 rounded-lg object-cover">
                CSPortfolio
            </a>
            <div class="flex flex-wrap items-center gap-4 text-sm">
                <span class="text-zinc-500 hidden lg:block">{{ auth()->user()->name }}was</span>
                <a href="{{ route('home') }}" class="hover:underline">Profiles</a>
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <a href="{{ route('profile.edit') }}" class="hover:underline">Settings</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="hover:underline" data-test="logout-button">Log out</button>
                </form>
            </div>
        </nav>
    </header>
    @yield('content')
</body>
</html>
