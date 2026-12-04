<?php

namespace App\Http\Controllers;

use App\Concerns\ProjectValidationRules;
use App\Models\User;
use App\Services\ProfileImages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class Dashboard extends Controller
{
    use ProjectValidationRules;

    private const SOCIAL_PLATFORMS = [
        'linkedin' => 'LinkedIn',
        'github' => 'GitHub',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'email' => 'Email',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdministrator = $user->can('manage-user-listings');

        $registrationOpen = $isAdministrator ? DB::table('site_settings')->where('id', 1)->value('registration_open') : null;

        abort_if($isAdministrator && $registrationOpen === null, 500, 'Registration settings are missing.');

        return view('dashboard', [
            'user' => $user,
            'socialPlatforms' => self::SOCIAL_PLATFORMS,
            'socials' => $user->socials()->pluck('url', 'platform')->all(),
            'managedUsers' => $isAdministrator
                ? User::query()->select(['id', 'name', 'email', 'bio', 'is_listed', 'is_hidden_by_admin'])
                    ->where('id', '!=', $user->getKey())->orderBy('name')->get()
                : null,
            'registrationOpen' => $registrationOpen,
        ]);
    }

    public function updateRegistration(Request $request): RedirectResponse
    {
        Gate::authorize('manage-user-listings');
        $validated = $request->validate(['registration_open' => ['required', 'boolean']]);
        $updated = DB::table('site_settings')->where('id', 1)->update([
            'registration_open' => (bool) $validated['registration_open'],
        ]);
        abort_if($updated === 0 && ! DB::table('site_settings')->where('id', 1)->exists(), 500, 'Registration settings are missing.');

        return redirect()->route('dashboard')->with('success', $validated['registration_open']
            ? 'Registration is open. Anyone can register.'
            : 'Registration is closed. Existing users can still log in.');
    }

    public function deleteUser(Request $request, User $user, ProfileImages $images): RedirectResponse
    {
        Gate::authorize('manage-user-listings');
        abort_if($user->is($request->user()), 403);
        $request->validate([
            'password' => ['required', 'current_password'],
            'confirmation' => ['required', 'in:DELETE'],
        ]);

        $paths = array_filter([
            $user->profile_photo_path,
        ]);
        foreach ($user->projects as $project) {
            array_push($paths, ...array_values($project->preview_images ?? []));
        }

        DB::transaction(function () use ($user): void {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });

        $cleanupFailed = false;
        foreach (array_unique($paths) as $path) {
            try {
                if (! $images->delete($path)) {
                    Log::warning('Failed to delete image for deleted user.', ['path' => $path]);
                    $cleanupFailed = true;
                }
            } catch (Throwable $exception) {
                report($exception);
                $cleanupFailed = true;
            }
        }

        if ($paths !== [] && config('filesystems.profile_storage') === 'local' && config('filesystems.profile_image_supabase_fallback')) {
            $cleanupFailed = true;
            Log::warning('Deleted user may have images in the read-only Supabase fallback.', ['user_id' => $user->getKey()]);
        }

        return redirect()->route('dashboard')->with($cleanupFailed ? 'warning' : 'success', $cleanupFailed
            ? 'The account was deleted, but some images could not be removed. Check the application logs and storage.'
            : 'The account and its project information were permanently deleted.');
    }

    public function updateListing(Request $request): RedirectResponse
    {
        $validated = $request->validate(['is_listed' => ['required', 'boolean']]);
        $user = $request->user();
        $user->is_listed = (bool) $validated['is_listed'];
        $user->save();

        return redirect()->route('dashboard')->with('success', $user->is_listed
            ? 'Your profile is set to appear on the home page when it is complete.'
            : 'Your profile was removed from the home page. Direct links still work.');
    }

    public function moderateListing(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-user-listings');
        abort_if($user->is($request->user()), 403);

        $validated = $request->validate(['is_hidden_by_admin' => ['required', 'boolean']]);
        $user->is_hidden_by_admin = (bool) $validated['is_hidden_by_admin'];
        $user->save();

        return redirect()->route('dashboard')->with('success', $user->is_hidden_by_admin
            ? 'The profile was removed from the home page. Direct links still work.'
            : 'The listing restriction was removed. The student can choose whether to appear.');
    }

    public function uploadUrl(Request $request, ProfileImages $images): JsonResponse
    {
        abort_unless($images->usesDirectUploads(), 404);

        $validated = $request->validate([
            'slot' => ['required', Rule::in(['profile_photo', 'desktop_1', 'desktop_2', 'desktop_3', 'desktop_4', 'desktop_5', 'desktop_6'])],
            'mime' => ['required', Rule::in(['image/jpeg', 'image/png', 'image/webp'])],
        ]);

        $user = $request->user();
        abort_if($user === null, 403);
        if ($request->session()->get('profile_upload_cleanup_at', 0) < now()->subHour()->timestamp) {
            $images->cleanupTemporary($user->getKey());
            $request->session()->put('profile_upload_cleanup_at', now()->timestamp);
        }

        $slot = $validated['slot'];
        $previous = $request->session()->get('profile_uploads.'.$slot);
        if ($previous && $previous['user_id'] === $user->getKey()) {
            $images->deleteTemporary($previous['path']);
        }

        $path = $user->getKey().'/'.Str::uuid();
        $url = $images->temporaryUploadUrl($path, $validated['mime']);
        $request->session()->put('profile_uploads.'.$slot, [
            'user_id' => $user->getKey(),
            'path' => $path,
            'mime' => $validated['mime'],
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);

        return response()->json(['url' => $url]);
    }

    public function store(Request $request, ProfileImages $images): RedirectResponse
    {
        // Checks if user is logged in
        $user = $request->user();
        abort_if($user === null, 403);

        // Validation rules for the social links: only known platforms are allowed, and email must be an email, others a URL
        $socialRules = [
            'socials' => ['required', 'array:'.implode(',', array_keys(self::SOCIAL_PLATFORMS))],
        ];

        foreach (array_keys(self::SOCIAL_PLATFORMS) as $platform) {
            $socialRules['socials.'.$platform] = $platform === 'email'
                ? ['nullable', 'email', 'max:2048']
                : ['nullable', 'url', 'max:2048'];
        }

        // Images uploaded directly to the staging bucket, rebuilt as files by the HydrateProfileUploads middleware
        $stagedFiles = $request->attributes->get('profile_staged_files', []);

        // Define validation rules for the core student profile fields
        $validationRules = [
            // Basic student identity and class block restriction
            'name' => ['required', 'string', 'max:255'],
            'block' => ['required', Rule::in(['BSCS-2A'])],

            // Optional personal bio and mandatory project overview
            'bio' => ['nullable', 'string', 'max:2000'],
            'project_description' => ['required', 'string', 'max:2000'],

            // Must be an HTTPS link pointing strictly to a valid github.com/owner/repo path
            'portfolio_repository_url' => ['required', 'url:https', 'max:2048', 'regex:~\Ahttps://github\.com/[a-zA-Z0-9][a-zA-Z0-9-]{0,38}/[a-zA-Z0-9_.-]+/?\z~i'],
            
            // Live deployed site link (allows HTTP or HTTPS)
            'portfolio_site_url' => ['required', 'url:http,https', 'max:2048'],

            // Optional avatar upload (JPG, JPEG, PNG, or WebP, max 2 MB)
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // Merge the dynamically generated social platform rules
            ...$socialRules,
        ];

        // Validate for each image (max 2048 KB or 2MD)
        foreach (['desktop_1', 'desktop_2', 'desktop_3', 'desktop_4', 'desktop_5', 'desktop_6'] as $slot) {
            $validationRules['previews.'.$slot] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        }

        // Staged files are merged in so they are validated like normal uploads
        $validated = Validator::make(array_replace_recursive($request->all(), $stagedFiles), $validationRules, [
            'portfolio_repository_url.regex' => 'Enter a GitHub repository URL, such as https://github.com/user/repository.',
        ])->validate();

        $previousPhoto = $user->profile_photo_path;
        $newPhoto = null;
        $newFiles = [];      // Paths uploaded in this request, deleted again if saving fails
        $replacedFiles = []; // Old paths, deleted only after the database update succeeds
        $newPreviews = [];   // Slot => path for previews uploaded in this request

        try {
            // Profile photo: prefer the staged file, otherwise the normal form upload
            $photo = $stagedFiles['profile_photo'] ?? $request->file('profile_photo');
            if ($photo !== null) {
                $newPhoto = $images->store($photo, 'profile-pictures');

                $newFiles[] = $newPhoto;

                if ($previousPhoto !== null) {
                    $replacedFiles[] = $previousPhoto;
                }
            }

            // For each desktop preview slot that has a new image, upload it to the preview-pictures folder
            foreach (['desktop_1', 'desktop_2', 'desktop_3', 'desktop_4', 'desktop_5', 'desktop_6'] as $slot) {
                $preview = $stagedFiles['previews['.$slot.']'] ?? $request->file('previews.'.$slot);
                if ($preview !== null) {
                    $previewPath = $images->store($preview, 'preview-pictures');
                    $newFiles[] = $previewPath;
                    $newPreviews[$slot] = $previewPath;

                    if (isset($user->preview_images[$slot])) {
                        $replacedFiles[] = $user->preview_images[$slot];
                    }
                }
            }

            DB::transaction(function () use ($user, $validated, $newPhoto, $newPreviews): void {
                // Keep existing previews and overwrite only the slots that got a new image
                $currentPreviews = $user->preview_images ?? [];
                $mergedPreviews = array_merge($currentPreviews, $newPreviews);

                $user->update([
                    'name' => $validated['name'],
                    'block' => $validated['block'],
                    'bio' => $validated['bio'] ?? null,
                    'project_description' => $validated['project_description'],
                    'portfolio_repository_url' => $validated['portfolio_repository_url'],
                    'portfolio_site_url' => $validated['portfolio_site_url'],
                    'profile_photo_path' => $newPhoto ?? $user->profile_photo_path,
                    'preview_images' => $mergedPreviews,
                ]);

                foreach (array_keys(self::SOCIAL_PLATFORMS) as $platform) {
                    $url = $validated['socials'][$platform] ?? null;

                    // A filled link is saved; an empty one removes the existing entry
                    if (filled($url)) {
                        $user->socials()->updateOrCreate(
                            ['platform' => $platform],
                            ['url' => $url],
                        );

                        continue;
                    }

                    $user->socials()->where('platform', $platform)->delete();
                }
            });
        } catch (Throwable $exception) {
            // Saving failed: remove the files uploaded in this request so nothing is orphaned in the bucket
            foreach ($newFiles as $path) {
                try {
                    if (! $images->delete($path)) {
                        Log::warning('Failed to delete uploaded image after profile update failed.', ['path' => $path]);
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }

        // Saved successfully: now it is safe to delete the images that were replaced
        foreach ($replacedFiles as $path) {
            try {
                if (! $images->delete($path)) {
                    Log::warning('Failed to delete replaced profile image.', ['path' => $path]);
                }
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }
        }

        return redirect()->route('dashboard')->with('success', 'Profile updated.');
    }
}
