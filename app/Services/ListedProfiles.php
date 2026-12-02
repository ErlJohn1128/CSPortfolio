<?php

namespace App\Services;

use App\Models\Social;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ListedProfiles
{
    /** @return Collection<int, User> */
    public function get(): Collection
    {
        $version = Cache::get('listed-profiles-version');
        if ($version === null) {
            $newVersion = (string) Str::uuid();
            Cache::add('listed-profiles-version', $newVersion, now()->addYears(5));
            $version = Cache::get('listed-profiles-version', $newVersion);
        }
        $cached = Cache::get('listed-profiles');
        if ($cached === null || $cached['version'] !== $version) {
            $cached = [
                'version' => $version,
                'records' => User::query()
                    ->select(['id', 'name', 'block', 'bio', 'project_description', 'profile_photo_path', 'preview_images', 'portfolio_repository_url', 'portfolio_site_url'])
                    ->where('is_listed', true)
                    ->where('is_hidden_by_admin', false)
                    ->whereNotNull('bio')
                    ->whereNotNull('profile_photo_path')
                    ->whereNotNull('portfolio_repository_url')
                    ->whereNotNull('portfolio_site_url')
                    ->with('socials')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (User $user, int $key): array => [
                        'user' => $user->getAttributes(),
                        'socials' => $user->socials->map(fn (Social $social): array => $social->getAttributes())->all(),
                    ])->all(),
            ];
            Cache::put('listed-profiles', $cached, 60);
        }

        return new Collection(array_map(function (array $record): User {
            $user = (new User)->newFromBuilder($record['user']);
            $user->setRelation('socials', Social::hydrate($record['socials']));

            return $user;
        }, $cached['records']));
    }

    public static function invalidate(): void
    {
        $invalidate = fn () => Cache::forever('listed-profiles-version', (string) Str::uuid());
        $invalidate();

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($invalidate);
        }
    }
}
