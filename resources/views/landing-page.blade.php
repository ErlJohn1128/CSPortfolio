@extends('layouts.layout', ['title' => __('Student profiles'), 'collage' => true])

@section('content')
    @php
        $profileImages = app(\App\Services\ProfileImages::class);
    @endphp
    
    <div class="relative isolate flex flex-col items-center min-h-screen py-2 px-2 sm:px-4 lg:px-6">
        <!-- Header Navigation -->
        <header class="px-2 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 w-full">
            <!-- Logo & Branding -->
            <div class="flex items-center gap-2 font-bold text-xs sm:text-sm lg:text-base">
                <img src="{{ asset('images/logo.png') }}" alt="CSPortfolio logo" class="size-8 sm:size-10 lg:size-12 shrink-0 rounded-lg object-cover">
                CSPortfolio
            </div>

            <!-- Navigation Links & Theme Toggle -->
            <nav class="flex flex-wrap items-center justify-end gap-2 sm:gap-3 py-2">
                <!-- Dark Mode Toggle -->
                <div class="flex items-center justify-center">
                    <input 
                        type="checkbox" 
                        aria-label="Toggle dark mode"
                        class="lamp-toggle text-base mx-auto focus:outline-none focus-visible:ring-2 focus-visible:ring-[#fdea7b]" 
                        id="mode-toggle"
                    />
                </div>

                <!-- Auth Links -->
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-md border border-zinc-300 px-2 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-md border border-zinc-300 px-2 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">Log in</a>
                    <a href="{{ route('register') }}" class="rounded-md border border-zinc-300 px-2 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">Register</a>
                @endauth
            </nav>
        </header>

        <div class="flex min-w-0 flex-col w-full px-2 sm:px-4 lg:px-6 mt-8 sm:mt-10 transition-opacity opacity-100 duration-750 lg:grow starting:opacity-0">
            <!-- Page Title & Description -->
            <header>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl my-2 sm:my-3 font-manrope font-semibold">
                    Meet CATSU Computer Science
                </h1>
                <p class="font-sans max-w-2xl text-sm sm:text-base text-gray-500 dark:text-zinc-400">
                    Browse profiles from Computer Science students at Catanduanes State University.
                </p>
            </header>

            <!-- Student Profiles Section -->
            <main class="border border-gray-300 rounded-md my-6 sm:my-10 flex w-full flex-col min-h-180 bg-white/35 backdrop-blur-xs dark:border-zinc-700 dark:bg-[#111111]/35">
                <!-- Filters & Search -->
                <div class="flex flex-col gap-3 mt-2 py-2 border-b border-gray-300 dark:border-zinc-700 px-2 sm:px-3 text-xs sm:text-sm">
                    <!-- Block Filter Tabs -->
                    <ul class="flex gap-3 sm:gap-6 overflow-x-auto pb-2">
                        @foreach ($blocks as $value => $label)
                            <li class="shrink-0">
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
                                            'cursor-pointer border-b-2 px-1 pb-1 font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500 whitespace-nowrap',
                                            'border-black dark:border-white' => $block === $value,
                                            'border-transparent text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white' => $block !== $value,
                                        ])
                                    >{{ $label }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>

                    <!-- Search Form -->
                    <form method="GET" action="{{ route('home') }}" role="search" aria-label="Filter and search profiles" class="flex min-w-0 items-center gap-2 rounded-md border border-gray-300 px-2 sm:px-3 py-2 focus-within:ring-2 focus-within:ring-zinc-400 dark:border-zinc-700">
                        <input type="hidden" name="block" value="{{ $block ?? '' }}">
                        <img 
                            src="{{ asset('images/search-gray.svg') }}"
                            alt="" class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0"
                        />
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            maxlength="255"
                            aria-label="Search profiles"
                            placeholder="Search profiles"
                            class="min-w-0 flex-1 bg-transparent text-sm text-zinc-900 focus:outline-none dark:text-zinc-100"
                        />
                        <button type="submit" class="font-medium text-xs sm:text-sm text-zinc-700 hover:underline dark:text-zinc-300 shrink-0">Search</button>
                    </form>
                </div>

                <!-- Student Cards Grid -->
                <div class="p-3 sm:p-4 md:p-6 lg:p-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5 lg:gap-6">
                    @forelse ($users as $student)
                        <!-- Student Card -->
                        <div class="group cursor-pointer relative flex flex-col overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-[#111111] hover:border-zinc-400 dark:hover:border-zinc-600 transition duration-200">
                            <!-- Carousel Section -->
                            <div class="relative">
                                @php
                                    $previews = $student->preview_images ?? [];
                                    $desktopPreviews = collect(range(1, 6))->filter(fn ($index) => filled($previews['desktop_'.$index] ?? null));
                                @endphp

                                <!-- Portfolio Preview Carousel -->
                                <div data-carousel class="relative flex aspect-video items-center justify-center bg-zinc-100 dark:bg-zinc-900">
                                    @forelse ($desktopPreviews as $index)
                                        <img src="{{ $profileImages->url($previews['desktop_'.$index]) }}" alt="Desktop preview {{ $index }} for {{ $student->name }}" loading="lazy" decoding="async" @class(['carousel-slide aspect-video w-full object-cover', 'hidden' => ! $loop->first]) />
                                    @empty
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">Portfolio previews not provided yet.</p>
                                    @endforelse

                                    <!-- Carousel Navigation Buttons -->
                                    @if ($desktopPreviews->count() > 1)
                                        <button type="button" class="carousel-nav" data-direction="-1" aria-label="Previous portfolio preview" class="absolute left-2 top-1/2 z-20 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80">
                                            <span aria-hidden="true">&lsaquo;</span>
                                        </button>
                                        <button type="button" class="carousel-nav" data-direction="1" aria-label="Next portfolio preview" class="absolute right-2 top-1/2 z-20 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80">
                                            <span aria-hidden="true">&rsaquo;</span>
                                        </button>
                                    @endif
                                </div>

                                <!-- Student Info Section -->
                                <div class="flex px-3 sm:px-4 md:px-6 gap-3 sm:gap-4">
                                    <!-- Profile Photo -->
                                    <div class="relative z-10 -mt-4 sm:-mt-5 flex h-14 sm:h-16 md:h-20 lg:h-24 w-14 sm:w-16 md:w-20 lg:w-24 shrink-0 items-center justify-center rounded-full border-4 border-white bg-slate-200 text-sm sm:text-lg font-semibold dark:border-[#111111] dark:bg-zinc-800">
                                        @if ($student->profile_photo_path)
                                            <img src="{{ $profileImages->url($student->profile_photo_path) }}" alt="Profile photo for {{ $student->name }}" loading="lazy" decoding="async" class="h-full w-full rounded-full object-cover" />
                                        @else
                                            {{ $student->initials() }}
                                        @endif
                                    </div>

                                    <!-- Name & Bio -->
                                    <div class="flex min-w-0 flex-1 flex-col justify-center">
                                        <h3 class="wrap-break-word font-semibold text-base sm:text-lg text-zinc-900 dark:text-zinc-100">
                                            {{ $student->name }}
                                        </h3>
                                        <p class="text-blue-400 text-xs sm:text-sm">
                                            {{ $student->block ?? 'Block not provided' }}
                                        </p>
                                        <p class="line-clamp-2 wrap-break-word text-xs sm:text-sm text-gray-600 italic justify">
                                            "{{ $student->bio }}"
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Project & Social Section -->
                            <div class="flex flex-col flex-1 px-3 sm:px-4 md:px-6 pb-3 sm:pb-4 pt-2">
                                <!-- Project Description -->
                                <div class="mt-2 sm:mt-3">
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                        Project description
                                    </h4>
                                    <p class="mt-1 wrap-break-word text-xs sm:text-sm text-justify text-zinc-600 dark:text-zinc-400 line-clamp-3">
                                        {{ $student->project_description ?: 'Not provided yet.' }}
                                    </p>
                                </div>

                                <!-- Social Links & Profile Button -->
                                <div class="flex mt-3 justify-start items-center gap-1.5 sm:gap-2">
                                    @foreach (['facebook' => 'facebook-icon.svg', 'linkedin' => 'linked-icon.svg', 'github' => 'github-icon.svg', 'instagram' => 'instagram-icon.svg', 'email' => 'email-icon.svg'] as $platform => $icon)
                                        @php($social = $student->socials->firstWhere('platform', $platform))
                                        @if ($social)
                                            <a 
                                                href="{{ $platform === 'email' ? 'mailto:'.$social->url : $social->url }}" 
                                                target="_blank" rel="noopener noreferrer"
                                                class="relative z-20 flex h-4 sm:h-5 w-4 sm:w-5 items-center justify-center motion-safe:transition-transform motion-safe:duration-200 motion-safe:hover:-translate-y-1 motion-safe:focus-visible:-translate-y-1"
                                                aria-label="Visit {{ ucfirst($platform) }} profile"
                                            >
                                                <img 
                                                    src="{{ asset('images/'.$icon) }}" 
                                                    alt="" 
                                                    @class(['h-full w-full object-contain opacity-60 transition-[filter,opacity] dark:opacity-100 dark:invert']) 
                                                />
                                            </a>
                                        @endif
                                    @endforeach

                                    <!-- View Profile Link -->
                                    <a
                                        href="{{ route('profile.student', $student) }}"
                                        class="ml-auto flex items-center justify-end cursor-pointer text-gray-500 hover:underline text-xs sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500"
                                    >
                                        See Profile
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <!-- Empty State -->
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">
                            {{ $search !== '' ? 'No matching profiles found.' : ($block !== null ? 'No complete profiles in this class yet.' : 'No complete profiles yet.') }}
                        </p>
                    @endforelse
                </div>
            </main>
        </div>

        @if (Route::has('register'))
            <div class="h-14.5 hidden lg:block"></div>
        @endif
    </div>
@endsection
