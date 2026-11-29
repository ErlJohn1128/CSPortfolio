@extends('layouts.layout', ['title' => __('Student profiles'), 'collage' => true])

@section('content')
    @php
        $profileImages = app(\App\Services\ProfileImages::class);
    @endphp
    
    <div class="relative isolate flex flex-col items-center min-h-screen py-2 mx-2 lg:mx-18">
        <header class="px-3 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-2 w-full">
            <div class="flex items-center gap-2 font-bold text-md">
                <img src="{{ asset('images/logo.png') }}" alt="" class="size-12 shrink-0 rounded-lg object-cover">
                CSPortfolio
            </div>
            <nav class="flex flex-wrap items-center justify-end gap-3 py-2 sm:p-4">
                <div class="flex items-center justify-center">
                    <input 
                        type="checkbox" 
                        aria-label="Toggle dark mode"
                        class="lamp-toggle text-base mx-auto focus:outline-none focus-visible:ring-2 focus-visible:ring-[#fdea7b]" 
                        id="mode-toggle"
                    />
                </div>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">Log in</a>
                    <a href="{{ route('register') }}" class="rounded-md border border-zinc-300 px-3 py-2 text-sm hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">Register</a>
                @endauth
            </nav>
        </header>

        <div class="flex min-w-0 flex-col w-full px-3 sm:px-6 mt-10 transition-opacity opacity-100 duration-750 lg:grow starting:opacity-0">
            <header>
                <h1 class="text-3xl sm:text-4xl my-3 font-manrope font-semibold">
                    Meet CATSU Computer Science
                </h1>
                <p class="font-sans max-w-2xl text-gray-500 dark:text-zinc-400">
                    Browse profiles from Computer Science students at Catanduanes State University.
                </p>
            </header>

            <!-- Table -->
            <main class="border border-gray-300 rounded-md my-10 flex w-full flex-col min-h-180 bg-white/35 backdrop-blur-xs dark:border-zinc-700 dark:bg-[#111111]/35">
                <div class="flex flex-col gap-3 mt-2 py-2 border-b border-gray-300 dark:border-zinc-700 px-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <ul class="flex p-2 gap-6">
                        @foreach ($blocks as $value => $label)
                            <li>
                                <form method="GET" action="{{ route('home') }}">
                                    @if ($search !== '')
                                        <input type="hidden" name="search" value="{{ $search }}">
                                    @endif
                                    <button
                                        type="submit"
                                        name="block"
                                        value="{{ $block === $value ? '' : $value }}"
                                        aria-pressed="{{ $block === $value ? 'true' : 'false' }}"
                                        @class([
                                            'cursor-pointer border-b-2 px-1 pb-1 font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500',
                                            'border-black dark:border-white' => $block === $value,
                                            'border-transparent text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white' => $block !== $value,
                                        ])
                                    >{{ $label }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                    <form method="GET" action="{{ route('home') }}" role="search" class="flex min-w-0 items-center gap-2 rounded-md border border-gray-300 px-3 py-2 focus-within:ring-2 focus-within:ring-zinc-400 dark:border-zinc-700 sm:w-72">
                        <input type="hidden" name="block" value="{{ $block ?? '' }}">
                        <img 
                            src="{{ asset('images/search-gray.svg') }}"
                            alt="" class="w-4 h-4 shrink-0"
                        />
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            maxlength="255"
                            aria-label="Search profiles"
                            placeholder="Search profiles"
                            class="min-w-0 flex-1 bg-transparent text-zinc-900 focus:outline-none dark:text-zinc-100"
                        />
                        <button type="submit" class="font-medium text-zinc-700 hover:underline dark:text-zinc-300">Search</button>
                    </form>
                </div>

                <div class="p-4 sm:p-6 lg:p-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    
                    @forelse ($users as $student)
                    
                    <!-- Card Container -->
                    <div class="group cursor-pointer relative flex flex-col overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-[#111111] hover:border-zinc-400 dark:hover:border-zinc-600 transition duration-200">
                        <div class="relative">
                            @php
                                $previews = $student->preview_images ?? [];
                                $desktopPreviews = collect(range(1, 3))->filter(fn ($index) => filled($previews['desktop_'.$index] ?? null));
                            @endphp
                            <div data-carousel class="relative flex aspect-video items-center justify-center bg-zinc-100 dark:bg-zinc-900">
                                @forelse ($desktopPreviews as $index)
                                    <img src="{{ $profileImages->url($previews['desktop_'.$index]) }}" alt="Desktop preview {{ $index }} for {{ $student->name }}" @class(['carousel-slide aspect-video w-full object-cover', 'hidden' => ! $loop->first]) />
                                @empty
                                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Portfolio previews not provided yet.</p>
                                @endforelse

                                @if ($desktopPreviews->count() > 1)
                                    <button type="button" onclick="changeSlide(this, -1)" aria-label="Previous portfolio preview" class="absolute left-2 top-1/2 z-20 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80">
                                        <span aria-hidden="true">&lsaquo;</span>
                                    </button>
                                    <button type="button" onclick="changeSlide(this, 1)" aria-label="Next portfolio preview" class="absolute right-2 top-1/2 z-20 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80">
                                        <span aria-hidden="true">&rsaquo;</span>
                                    </button>
                                @endif
                            </div>

                            <div class="flex px-6 gap-4">
                                <div aria-hidden="true" class="relative z-10 -mt-5 flex h-16 w-16 shrink-0 items-center justify-center rounded-full border-4 border-white bg-slate-200 text-xl font-semibold dark:border-[#111111] dark:bg-zinc-800 sm:h-24 sm:w-24">
                                    @if ($student->profile_photo_path)
                                        <img src="{{ $profileImages->url($student->profile_photo_path) }}" alt="Profile photo" class="h-full w-full rounded-full object-cover" />
                                    @else
                                        {{ $student->initials() }}
                                    @endif
                                </div>

                                <div class="flex min-w-0 flex-1 flex-col justify-center">
                                    <h3 class="wrap-break-word font-semibold text-lg text-zinc-900 dark:text-zinc-100">
                                        {{ $student->name }}
                                    </h3>
                                    <p class="text-blue-400 text-sm">
                                        {{ $student->block ?? 'Block not provided' }}
                                    </p>
                                    <p class="wrap-break-word text-sm text-gray-600 italic justify">
                                        "{{ $student->bio }}"
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col flex-1 px-6 pb-4 pt-2">
                            <div class="mt-3">
                                <h4 class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                    Project description
                                </h4>
                                <p class="mt-1 wrap-break-word text-sm text-justify text-zinc-600 dark:text-zinc-400 line-clamp-3">
                                    {{ $student->project_description ?: 'Not provided yet.' }}
                                </p>
                            </div>

                            <!-- Redirection -->
                            <div class="flex mt-3 justify-start items-center gap-2">
                                @foreach (['facebook' => 'facebook-icon.svg', 'linkedin' => 'linked-icon.svg', 'github' => 'github-icon.svg', 'instagram' => 'instagram-icon.svg', 'email' => 'email-icon.svg'] as $platform => $icon)
                                    @php($social = $student->socials->firstWhere('platform', $platform))
                                    @if ($social)

                                        <a 
                                            href="{{ $platform === 'email' ? 'mailto:'.$social->url : $social->url }}" 
                                            target="_blank" rel="nonreferrer noopener"
                                            class="relative z-20 flex h-5 w-5 items-center justify-center motion-safe:transition-transform motion-safe:duration-200 motion-safe:hover:-translate-y-1 motion-safe:focus-visible:-translate-y-1"
                                        >
                                            <img 
                                                src="{{ asset('images/'.$icon) }}" 
                                                alt="{{ match ($platform) { 'github' => 'GitHub', 'linkedin' => 'LinkedIn', default => ucfirst($platform) } }}" 
                                                @class(['h-full w-full object-contain opacity-60 transition-[filter,opacity] dark:opacity-100 dark:invert']) 
                                            />
                                        </a>
                                    @endif
                                @endforeach

                                <a
                                    href="{{ route('profile.student', $student) }}"
                                    class="flex flex-1 items-center justify-end cursor-pointer text-gray-500 hover:underline text-xs after:absolute after:inset-0 after:z-10 after:content-[''] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500"
                                >
                                    See Profile
                                </a>
                            </div>
                        </div>

                    </div>
                    @empty
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $search !== '' ? 'No matching profiles found.' : ($block !== null ? 'No complete profiles in this class yet.' : 'No complete profiles yet.') }}</p>
                    @endforelse
                </div>
            </main>
        </div>

        <footer class="w-full border-t border-zinc-200 px-6 py-4 text-sm text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">
            <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div><p>&copy; {{ date('Y') }} CSPortfolio</p><p>Terms & Conditions</p></div>
                <p>Made by
                    @if (filled(config('app.portfolio_owner_id')))
                        <a href="{{ route('profile.student', config('app.portfolio_owner_id')) }}" class="hover:underline focus-visible:outline-2 focus-visible:outline-offset-2">Earl John Bozar</a>
                    @else
                        Earl John Bozar
                    @endif
                </p>
            </div>
        </footer>
        @if (Route::has('register'))
            <div class="h-14.5 hidden lg:block"></div>
        @endif
    </div>
@endsection
