<footer class="w-full border-t border-zinc-200 px-6 py-4 text-sm text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">
    <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p>&copy; {{ date('Y') }} CSPortfolio</p>
        </div>
        <p>Made by
            @if (filled(config('app.portfolio_owner_id')))
                <a href="{{ route('profile.student', config('app.portfolio_owner_id')) }}" class="hover:underline focus-visible:outline-2 focus-visible:outline-offset-2">Earl John Bozar</a>
            @else
                Earl John Bozar
            @endif
        </p>
    </div>
</footer>