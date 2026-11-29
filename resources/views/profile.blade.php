@extends('layouts.layout', ['title' => __('Student profile'), 'collage' => true])

@section('content')
    <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-8 px-6 py-10">
        <a href="{{ route('home') }}" class="w-fit rounded-md text-sm font-medium text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white">
            &larr; Back to profiles
        </a>

        <article class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-[#111111]">
    
                @if (isset($student))
                    @php
                        $previews = $student->preview_images ?? [];
                        $desktopPreviews = collect(range(1, 3))->filter(fn ($index) => filled($previews['desktop_'.$index] ?? null));
                    @endphp
                    <div data-carousel class="relative flex min-h-45 items-center justify-center overflow-hidden bg-gradient-to-br from-slate-100 via-white to-blue-100 p-6 dark:from-slate-950 dark:via-slate-900 dark:to-indigo-950">
                        <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgba(100,116,139,0.12)_1px,transparent_1px),linear-gradient(to_bottom,rgba(100,116,139,0.12)_1px,transparent_1px)] bg-size-[40px_40px] mask-radial-from-20% mask-radial-to-90% dark:opacity-40"></div>
                        <div aria-hidden="true" class="pointer-events-none absolute -left-20 -top-32 h-80 w-80 rounded-full bg-sky-300/30 blur-3xl dark:bg-blue-500/15"></div>
                        <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -right-16 h-80 w-80 rounded-full bg-indigo-300/30 blur-3xl dark:bg-indigo-500/20"></div>
                        <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-40 h-80 w-80 rounded-full border border-slate-400/20 dark:border-white/10"></div>
                        @forelse ($desktopPreviews as $index)
                            <div @class(['carousel-slide relative w-full', 'hidden' => ! $loop->first])>
                                <div class="mx-auto max-w-4xl rounded-lg border border-white/70 bg-white p-1 shadow-2xl shadow-slate-900/20 dark:border-white/15 dark:bg-slate-800 dark:shadow-black/40 sm:p-1.5">
                                    <img src="{{ app(\App\Services\ProfileImages::class)->url($previews['desktop_'.$index]) }}" alt="Desktop preview {{ $index }} for {{ $student->name }}" class="aspect-video w-full rounded-sm object-cover" />
                                </div>
                            </div>
                        @empty
                            <p class="relative text-sm text-zinc-600 dark:text-zinc-400">Portfolio previews not provided yet.</p>
                        @endforelse
                        @if ($desktopPreviews->count() > 1)
                            <button type="button" onclick="changeSlide(this, -1)" aria-label="Previous portfolio preview" class="absolute left-2 top-1/2 z-20 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80"><span aria-hidden="true">&lsaquo;</span></button>
                            <button type="button" onclick="changeSlide(this, 1)" aria-label="Next portfolio preview" class="absolute right-2 top-1/2 z-20 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80"><span aria-hidden="true">&rsaquo;</span></button>
                        @endif
                    </div>
                @else
                    <figure class="relative min-h-64 bg-zinc-100 dark:bg-zinc-900">
                        <img
                            src="{{ asset('images/test-white-bg.png') }}"
                            alt="Portfolio preview for Allen Bien Carlo T. Tatel"
                            class="h-full min-h-64 w-full object-cover"
                        >
                        <figcaption class="absolute bottom-4 left-4 rounded-full bg-black/65 px-3 py-1 text-xs font-medium text-white">
                            Portfolio preview
                        </figcaption>
                    </figure>
                @endif

                <div class="p-5 sm:p-6">
                    <div class="flex items-center gap-4">
                        @if (isset($student) && $student->profile_photo_path)
                            <img src="{{ app(\App\Services\ProfileImages::class)->url($student->profile_photo_path) }}" alt="Profile picture of {{ $student->name }}" class="h-16 w-16 shrink-0 rounded-full object-cover" />
                        @endif
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-blue-500">{{ isset($student) ? ($student->block ?? 'Block not provided') : 'BSCS-2A' }}</p>
                            <h1 class="mt-1 break-words text-xl font-semibold leading-tight tracking-tight sm:text-2xl">
                                {{ $student->name ?? 'Allen Bien Carlo T. Tatel' }}
                            </h1>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-4 border-t border-zinc-200 pt-4 dark:border-zinc-800 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] sm:gap-6">
                        <div class="min-w-0">
                            <h2 class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Email address</h2>
                            @if (isset($student) && $socials->has('email'))
                                <a class="mt-1 block w-fit break-all text-sm leading-5 hover:underline" href="mailto:{{ $socials['email'] }}">{{ $socials['email'] }}</a>
                            @else
                                <p class="mt-1 text-sm leading-5">Not provided</p>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Bio</h2>
                            <p class="mt-1 max-w-prose break-words text-sm leading-5 text-zinc-700 dark:text-zinc-300">
                                {{ isset($student) ? $student->bio : '...' }}
                            </p>
                        </div>
                    </div>
                </div>
       
        </article>

        <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-[#111111] sm:p-8">
            <h2 class="text-xl font-semibold">Project description</h2>
            <p class="mt-3 whitespace-pre-line break-words text-sm text-zinc-700 dark:text-zinc-300">{{ isset($student) && filled($student->project_description) ? $student->project_description : 'Not provided yet.' }}</p>
        </section>

        <div>
            <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-[#111111]">
                <h2 class="text-lg font-semibold">Socials</h2>
                <dl class="mt-5 flex flex-col gap-4">
                    <div>
                        <dt class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Facebook</dt>
                        <dd class="mt-1">
                            @if (isset($student) && $socials->has('facebook'))
                                <a class="break-all hover:underline" href="{{ $socials['facebook'] }}">{{ $socials['facebook'] }}</a>
                            @else
                                Not provided
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-zinc-500 dark:text-zinc-400">LinkedIn</dt>
                        <dd class="mt-1">
                            @if (isset($student) && $socials->has('linkedin'))
                                <a class="break-all hover:underline" href="{{ $socials['linkedin'] }}">{{ $socials['linkedin'] }}</a>
                            @else
                                Not provided
                            @endif
                        </dd>
                    </div>
                    @if (isset($student))
                        @foreach (['github' => 'GitHub', 'instagram' => 'Instagram'] as $platform => $label)
                            @if ($socials->has($platform))
                                <div>
                                    <dt class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                                    <dd class="mt-1"><a class="break-all hover:underline" href="{{ $socials[$platform] }}">{{ $socials[$platform] }}</a></dd>
                                </div>
                            @endif
                        @endforeach
                    @endif
                </dl>
            </section>
        </div>

        

        <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-[#111111] sm:p-8">
            <h2 class="text-xl font-semibold">Portfolio links</h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-zinc-50 p-4 hover:bg-zinc-100 focus-within:bg-zinc-100 dark:bg-zinc-900 dark:hover:bg-zinc-800 dark:focus-within:bg-zinc-800">
                    <h3 class="font-medium">Deployed portfolio</h3>
                    @if (isset($student) && filled($student->portfolio_site_url))
                        <a class="mt-2 block break-all text-sm text-zinc-600 dark:text-zinc-400" href="{{ $student->portfolio_site_url }}">{{ $student->portfolio_site_url }}</a>
                    @else
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Link not provided yet.</p>
                    @endif
                </div>
                <div class="rounded-xl bg-zinc-50 p-4 hover:bg-zinc-100 focus-within:bg-zinc-100 dark:bg-zinc-900 dark:hover:bg-zinc-800 dark:focus-within:bg-zinc-800">
                    <h3 class="font-medium">Repository</h3>
                    @if (isset($student) && filled($student->portfolio_repository_url))
                        <a class="mt-2 block break-all text-sm text-zinc-600 dark:text-zinc-400" href="{{ $student->portfolio_repository_url }}">{{ $student->portfolio_repository_url }}</a>
                    @else
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Link not provided yet.</p>
                    @endif
                </div>
            </div>
        </section>
    </main>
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
@endsection
