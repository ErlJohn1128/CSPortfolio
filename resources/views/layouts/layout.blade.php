<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-white dark:bg-[#111111]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    
    <title>
        {{ filled($title ?? null) ? $title . ' - ' . config('app.name', 'CSPortfolio') : config('app.name', 'CSPortfolio') }}
    </title>
    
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
<body @class(['font-sans text-zinc-900 dark:text-zinc-100', 'relative isolate min-h-screen' => $collage ?? false])>
    @if ($collage ?? false)
        <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
            <div class="grid grid-cols-1 items-start gap-1 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <img src="{{ asset('images/bscs2a/group-pic-1.jpg') }}" alt="" decoding="async" class="h-auto w-full" />
                    <div class="mt-1 grid grid-cols-3 items-start gap-1">
                        <img src="{{ asset('images/bscs2a/pe-time.jpg') }}" alt="" decoding="async" class="h-auto w-full" />
                        <img src="{{ asset('images/bscs2a/bongalos-trisha-mark.jpg') }}" alt="" decoding="async" class="h-auto w-full" />
                        <img src="{{ asset('images/bscs2a/earl-bien.jpg') }}" alt="" decoding="async" class="h-auto w-full" />
                    </div>
                </div>
                <div class="grid grid-cols-2 items-start gap-1 sm:grid-cols-1">
                    <img src="{{ asset('images/bscs2a/activity-1.jpg') }}" alt="" decoding="async" class="h-auto w-full" />
                    <img src="{{ asset('images/bscs2a/classroom-pic.jpg') }}" alt="" decoding="async" class="h-auto w-full" />
                    <img src="{{ asset('images/bscs2a/small-group-pic-1.jpg') }}" alt="" decoding="async" class="h-auto w-full" />
                </div>
            </div>
            <div class="absolute inset-0 bg-gradient-to-b from-white/75 via-white/85 to-white/95 dark:from-[#111111]/75 dark:via-[#111111]/90 dark:to-[#111111]/95"></div>
        </div>
    @endif
    @yield('content')
    @include('layouts.footer')
</body>
</html>