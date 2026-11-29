@extends('layouts.app', ['title' => __('Settings')])

@section('content')
<main class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold">{{ __('Settings') }}</h1>
    <p class="mt-1 text-sm text-zinc-500">{{ __('Manage your profile and account settings') }}</p>
    <div class="mt-8 grid gap-8 md:grid-cols-[12rem_minmax(0,1fr)]">
        <nav aria-label="{{ __('Settings') }}" class="flex gap-4 text-sm md:flex-col">
            <a href="{{ route('profile.edit') }}" @class(['font-semibold' => $section === 'profile'])>{{ __('Profile') }}</a>
            <a href="{{ route('security.edit') }}" @class(['font-semibold' => $section === 'security'])>{{ __('Security') }}</a>
            <a href="{{ route('appearance.edit') }}" @class(['font-semibold' => $section === 'appearance'])>{{ __('Appearance') }}</a>
        </nav>
        <section class="min-w-0 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
            @if (session('status'))
                <p role="status" class="mb-5 text-sm text-green-700 dark:text-green-400">
                    {{ session('status') === 'verification-link-sent' ? __('A new verification link has been sent to your email address.') : session('status') }}
                </p>
            @endif
            @if ($section === 'profile')
                <h2 class="text-xl font-semibold">{{ __('Profile') }}</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Update your name and email address') }}</p>
                <form method="POST" action="{{ route('profile.update') }}" class="mt-6 flex flex-col gap-5">
                    @csrf
                    @method('PATCH')
                    <div class="flex flex-col gap-2">
                        <label for="name">{{ __('Name') }}</label>
                        <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required autofocus autocomplete="name" class="rounded-md border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                        @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="email">{{ __('Email') }}</label>
                        <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required autocomplete="email" class="rounded-md border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                        @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="w-fit rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-zinc-100 dark:text-zinc-900">{{ __('Save') }}</button>
                </form>
                @if (! auth()->user()->hasVerifiedEmail())
                    <p class="mt-5 text-sm">{{ __('Your email address is unverified.') }}</p>
                    <form method="POST" action="{{ route('verification.send') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="text-sm text-blue-600 underline dark:text-blue-400">{{ __('Click here to re-send the verification email.') }}</button>
                    </form>
                @else
                    <details class="mt-10" @if ($errors->deleteAccount->any()) open @endif>
                        <summary class="cursor-pointer font-semibold text-red-600">{{ __('Delete account') }}</summary>
                        <p class="mt-3 text-sm text-zinc-500">{{ __('Your account and all its data will be permanently deleted. Enter your password to confirm.') }}</p>
                        <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 flex flex-col gap-3">
                            @csrf
                            @method('DELETE')
                            <label for="delete-password">{{ __('Password') }}</label>
                            <input id="delete-password" name="password" type="password" required autocomplete="current-password" class="rounded-md border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                            @if ($errors->deleteAccount->has('password')) <p class="text-sm text-red-600">{{ $errors->deleteAccount->first('password') }}</p> @endif
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" data-show-password> {{ __('Show password') }}</label>
                            <button type="submit" class="w-fit rounded-md bg-red-700 px-4 py-2 text-white">{{ __('Delete account') }}</button>
                        </form>
                    </details>
                @endif
            @elseif ($section === 'security')
                <h2 class="text-xl font-semibold">{{ __('Update password') }}</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Ensure your account is using a long, random password to stay secure') }}</p>
                <form method="POST" action="{{ route('security.update') }}" class="mt-6 flex flex-col gap-5">
                    @csrf
                    @method('PUT')
                    @foreach (['current_password' => __('Current password'), 'password' => __('New password'), 'password_confirmation' => __('Confirm password')] as $field => $label)
                        <div class="flex flex-col gap-2">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="password" required autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}" class="rounded-md border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                            @error($field) <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" data-show-password> {{ __('Show password') }}</label>
                    <button type="submit" data-test="update-password-button" class="w-fit rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-zinc-100 dark:text-zinc-900">{{ __('Save') }}</button>
                </form>
            @else
                <h2 class="text-xl font-semibold">{{ __('Appearance') }}</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Update the appearance settings for your account') }}</p>
                <label for="appearance" class="mt-6 block">{{ __('Theme') }}</label>
                <select id="appearance" data-appearance class="mt-2 rounded-md border border-zinc-300 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                    <option value="light">{{ __('Light') }}</option>
                    <option value="dark">{{ __('Dark') }}</option>
                    <option value="system">{{ __('System') }}</option>
                </select>
            @endif
        </section>
    </div>
</main>
@endsection
