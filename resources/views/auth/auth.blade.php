@php
    [$heading, $description] = match ($page) {
        'login' => [__('Log in to your account'), __('Enter your email and password below to log in')],
        'register' => [__('Create an account'), __('Register to share your portfolio.')],
        'forgot' => [__('Forgot password'), __('Enter your email to receive a password reset link')],
        'reset' => [__('Reset password'), __('Please enter your new password below')],
        'verify' => [__('Verify your email'), __('Verify your email address to edit your profile. Request a verification link below, then return here and refresh after verifying.')],
    };
@endphp
@extends('layouts.layout', ['title' => $heading])

@section('content')
<div class="flex min-h-screen flex-col lg:grid lg:grid-cols-2">

    {{-- Side Content --}}
    <aside class="bg-zinc-900 px-6 py-7 text-white sm:px-10 lg:flex lg:flex-col lg:justify-between lg:p-12">
        <a href="{{ route('home') }}" class="flex w-fit items-center gap-2 text-sm lg:text-base font-semibold">
            <img src="{{ asset('images/logo.png') }}" alt="" class="size-8 lg:size-12 shrink-0 rounded-lg object-cover">
            CSPortfolio
        </a>
        <div class="hidden max-w-lg lg:block">
            <h2 class="text-4xl font-semibold">{{ __('Need help?') }}</h2>
            <p class="text-zinc-400">Notes. Only CS2A are allowed to register.</p>
            <p class="mt-5 text-zinc-300">{{ __('If something goes wrong, please contact Earl John Bozar on Messenger or by email. Thank you!') }}</p>
        </div>
    </aside>

    <main class="flex flex-1 items-center justify-center px-6 py-12 sm:px-10">
        <div class="w-full max-w-md">
            <a href="{{ route('home') }}" class="mb-8 inline-block text-sm text-zinc-500 hover:underline">&larr; {{ __('Back to profiles') }}</a>
            <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-600 dark:text-blue-400">CSPortfolio</p>
                <h1 class="mt-2 text-2xl font-semibold">{{ $heading }}</h1>
                <p class="mt-2 text-sm text-zinc-500">{{ $description }}</p>

                @if (session('status'))
                    <p role="status" class="mt-5 text-sm text-green-700 dark:text-green-400">
                        {{ session('status') === 'verification-link-sent' ? (config('mail.default') === 'log' ? __('The verification message was logged, not emailed.') : __('A verification link has been sent to your email address.')) : session('status') }}
                    </p>
                @endif

                @if ($page === 'verify')
                    @if (config('mail.default') === 'log')
                        <p class="mt-5 text-sm text-amber-700 dark:text-amber-400">{{ __('Email delivery is not configured. Please contact the site administrator.') }}</p>
                    @endif

                    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
                        @csrf
                        <button type="submit" class="w-full rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-zinc-100 dark:text-zinc-900">{{ __('Send verification email') }}</button>
                    </form>

                    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
                        @csrf
                        <button type="submit" data-test="logout-button" class="text-sm underline">{{ __('Log out') }}</button>
                    </form>

                @elseif ($page === 'register' && ($registrationClosed ?? false))
              
                    <p role="status" class="mt-6 text-sm text-amber-700 dark:text-amber-300">
                        {{ __('Registration is currently closed. Please contact the administrator.') }}
                    </p>
                    <p class="mt-5 text-center text-sm">
                        {{ __('Already have an account?') }} 
                        <a href="{{ route('login') }}" class="underline">
                            {{ __('Log in') }}
                        </a>
                    </p>

                @else
                    <form method="POST" action="{{ match ($page) { 'login' => route('login.store'), 'register' => route('register.store'), 'forgot' => route('password.email'), 'reset' => route('password.update') } }}" class="mt-6 flex flex-col gap-5">
                        @csrf

                        @if ($page === 'reset')
                            <input type="hidden" name="token" value="{{ request()->route('token') }}">
                        @endif

                        @if ($page === 'register')
                            <div class="flex flex-col gap-2">
                                <label for="name">{{ __('Name') }}</label>
                                <input 
                                    id="name" name="name" 
                                    value="{{ old('name') }}" 
                                    required autocomplete="name" 
                                    class="rounded-md border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950"
                                >
                                @error('name')
                                <p class="text-sm text-red-600">
                                    {{ $message }}
                                </p> 
                                @enderror
                            </div>
                        @endif

                        <div class="flex flex-col gap-2">
                            <label for="email">
                                {{ __('Email address') }}
                            </label>
                            <input 
                                id="email" name="email" type="email" 
                                value="{{ old('email', $page === 'reset' ? request('email') : '') }}" 
                                required autocomplete="email" 
                                class="rounded-md border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950"
                            >
                            @error('email') 
                            <p class="text-sm text-red-600">
                                {{ $message }}
                            </p> 
                            @enderror
                        </div>

                        @if ($page !== 'forgot')
                            <div class="flex flex-col gap-2">
                                <label for="password">
                                    {{ __('Password') }}
                                </label>
                                <input 
                                    id="password" name="password" type="password" 
                                    required autocomplete="{{ $page === 'login' ? 'current-password' : 'new-password' }}" 
                                    class="rounded-md border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950"
                                >
                                @error('password') 
                                <p class="text-sm text-red-600">
                                    {{ $message }}
                                </p>
                                @enderror
                            </div>
                            
                            @if ($page === 'register' || $page === 'reset')
                                <div class="flex flex-col gap-2">
                                    <label for="password_confirmation">{{ __('Confirm password') }}</label>
                                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="rounded-md border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                                </div>
                            @endif

                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" data-show-password>
                                {{ __('Show password') }}
                            </label>
                        @endif
                        
                        @if ($page === 'login')
                            <div class="flex items-center justify-between gap-2 text-xs lg:text-sm">
                                <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> 
                                    {{ __('Remember me') }}
                                </label>
                                <a href="{{ route('password.request') }}" class="underline">
                                    {{ __('Forgot your password?') }}
                                </a>
                            </div>
                        @endif
                        <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-zinc-100 dark:text-zinc-900">{{ match ($page) { 'login' => __('Log in'), 'register' => __('Create account'), 'forgot' => __('Email password reset link'), 'reset' => __('Reset password') } }}</button>
                    </form>
                    @if ($page === 'login')
                        <p class="mt-5 text-center text-sm">
                            {{ __('Need an account?') }} <a href="{{ route('register') }}" class="underline">{{ __('Register') }}</a>
                        </p>
                    @elseif ($page === 'register' || $page === 'forgot')
                        <p class="mt-5 text-center text-sm">
                            {{ __('Already have an account?') }} <a href="{{ route('login') }}" class="underline">{{ __('Log in') }}</a>
                        </p>
                    @endif
                @endif
            </div>
        </div>
    </main>
</div>
@endsection
