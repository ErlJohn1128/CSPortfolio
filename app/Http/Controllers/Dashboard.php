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

    /**
     * Gathers the logged-in user's profile data, social links, and (if admin)
     * site registration status and student list, then renders the dashboard view.
     *
     * @param Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        /**
         * Checks if admin
         */
        $isAdministrator = $user->can('manage-user-listings');

        /**
         * If open, sends the $registrationOpen data
         */
        $registrationOpen = $isAdministrator ?  
            DB::table('site_settings')->where('id', 1)->value('registration_open') : null;

        /**
         * If admin and $registrationOpen data is missing, return 500 Internal Server Error
         */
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

    /**
     * Allows an admin to toggle whether new users can register on the site.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function updateRegistration(Request $request): RedirectResponse
    {
        /**
         * Block anyone who doesn't have the 'manage-user-listings' admin permission
         */
        Gate::authorize('manage-user-listings');

        /**
         * Make sure the form sent 'registration_open' as a valid boolean (true/false, 1/0)
         */
        $validated = $request->validate([
            'registration_open' => ['required', 'boolean']
        ]);
        
        $updated = DB::table('site_settings')->where('id', 1)->update([
            'registration_open' => (bool) $validated['registration_open'],
        ]);

        /**
         * If 0 rows changed AND row #1 doesn't even exist in the table, crash with a 500 error (missing seeder/migration data)
         */
        abort_if($updated === 0 && ! DB::table('site_settings')->where('id', 1)->exists(), 500, 'Registration settings are missing.');

        return redirect()->route('dashboard')->with('success', $validated['registration_open']
            ? 'Registration is open. Anyone can register.'
            : 'Registration is closed. Existing users can still log in.');
    }

    /**
     * Permanently deletes a target user's account, password reset tokens, and uploaded images.
     * Requires the admin's current password and typing "DELETE" to confirm.
     *
     * @param Request $request
     * @param User $user
     * @param ProfileImages $images
     * @return RedirectResponse
     */
    public function deleteUser(Request $request, User $user, ProfileImages $images): RedirectResponse
    {
        /**
         * Block anyone who doesn't have the 'manage-user-listings' admin permission
         */
        Gate::authorize('manage-user-listings');

        /**
         * Stop Admin from deleting own account
         */
        abort_if($user->is($request->user()), 403);

        /**
         * Ensure that they know the password and confirmation is confirmed
         */
        $request->validate([
            'password' => ['required', 'current_password'],
            'confirmation' => ['required', 'in:DELETE'],
        ]);

        /**
         * Stores all photo paths into $paths
         */
        $paths = array_filter([
            $user->profile_photo_path,
        ]);

        /**
         * Gets all the preview images for user project and add it to $paths array
         * Note: Commented out as this feature is not yet implemented
         * - The users still cannot post projects other than their portfolio project
         */
    
        /*
        foreach ($user->projects as $project) {
            array_push($paths, ...array_values($project->preview_images ?? []));
        }
        */

        /**
         * Delete the user's password reset tokens and the user row inside an all-or-nothing DB transaction
         */
        DB::transaction(function () use ($user): void {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });

        /**
         * Now that the DB records are gone, loop through every unique image path and delete it from storage
         */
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

        /**
         * It said, deletion might error so this is what will happen which it will fail,
         * because of read-only database
         */
        if ($paths !== [] && config('filesystems.profile_storage') === 'local' && config('filesystems.profile_image_supabase_fallback')) {
            $cleanupFailed = true;
            Log::warning('Deleted user may have images in the read-only Supabase fallback.', ['user_id' => $user->getKey()]);
        }

        /**
         * Send the temporary upload URL back to frontend JS as JSON so it can PUT the file there
         */
        return redirect()->route('dashboard')->with($cleanupFailed ? 'warning' : 'success', $cleanupFailed
            ? 'The account was deleted, but some images could not be removed. Check the application logs and storage.'
            : 'The account and its project information were permanently deleted.');
    }

    /**
     * Summary of updateListing
     * 
     * Allows the user to toggle whether their own profile
     * is listed on the home page.
     * 
     * @param Request $request
     * @return RedirectResponse
     */
    public function updateListing(Request $request): RedirectResponse
    {
        /**
         * Make sure the form sent 'is_hidden_by_admin' as a valid boolean (true/false, 1/0)
         */
        $validated = $request->validate([
            'is_listed' => ['required', 'boolean']
        ]);

        $user = $request->user();

        /**
         * Update their visibility preference and save to the database
         */
        $user->is_listed = (bool) $validated['is_listed'];
        $user->save();

        /**
         * Redirect with a message
         */
        return redirect()->route('dashboard')->with('success', $user->is_listed
            ? 'Your profile is set to appear on the home page when it is valid.'
            : 'Your profile was removed from the home page. Direct links still work.');
    }

    /**
     * Summary of moderateListing
     * 
     * For me (admin) to hide or unhide a student's profile from the home page.
     * Direct profile URLs still work even when hidden.
     * 
     * @param Request $request
     * @param User $user
     * @return RedirectResponse
     */
    public function moderateListing(Request $request, User $user): RedirectResponse
    {
        /**
         * Check if the user has the ability to 'manage-user-listings'
         */
        Gate::authorize('manage-user-listings');

        /**
         * Prevention of hiding own 'is_hidden_by_admin' because 
         * I (admin) already have the user toggle
         */
        abort_if($user->is($request->user()), 403);

        $validated = $request->validate([
            'is_hidden_by_admin' => ['required', 'boolean']
        ]);

        /**
         * Cast the validated value to a strict PHP true/false boolean and save it to the target student
         */
        $user->is_hidden_by_admin = (bool) $validated['is_hidden_by_admin'];
        $user->save();

        /**
         * Redirect with a message
         */
        return redirect()->route('dashboard')->with('success', $user->is_hidden_by_admin
            ? 'The profile was hidden from the home page. Direct links still work.'
            : 'The listing restriction was removed.');
    }

    /**
     * Summary of uploadUrl
     * 
     * Generates a temporary, signed upload URL so the browser can upload
     * a profile or preview image straight to storage (bypassing PHP) before
     * the main form is submitted, and records that upload receipt in the session.
     * 
     * @param Request $request
     * @param ProfileImages $images
     * @return JsonResponse
     */
    public function uploadUrl(Request $request, ProfileImages $images): JsonResponse
    {
        // Stop with a 404 if direct-to-bucket uploads are turned off in this environment
        abort_unless($images->usesDirectUploads(), 404);

        /**
         * Validate the JSON payload sent by frontend JS:
         * - 'slot' must be one of the 7 allowed image slots (no arbitrary folder names)
         * - 'mime' must be a supported image type (JPG, PNG, or WebP)
         */
        $validated = $request->validate([
            'slot' => ['required', Rule::in(['profile_photo', 'desktop_1', 'desktop_2', 'desktop_3', 'desktop_4', 'desktop_5', 'desktop_6'])],
            'mime' => ['required', Rule::in(['image/jpeg', 'image/png', 'image/webp'])],
        ]);

        $user = $request->user();
        abort_if($user === null, 403);

        /**
         * Once per hour, sweep and delete any old abandoned temporary uploads belonging to this user
         */
        if ($request->session()->get('profile_upload_cleanup_at', 0) < now()->subHour()->timestamp) {
            $images->cleanupTemporary($user->getKey());
            $request->session()->put('profile_upload_cleanup_at', now()->timestamp);
        }

        /**
         * If the user already staged an image for this same slot earlier without saving, delete that old temp file
         */
        $slot = $validated['slot'];
        $previous = $request->session()->get('profile_uploads.'.$slot);
        if ($previous && $previous['user_id'] === $user->getKey()) {
            $images->deleteTemporary($previous['path']);
        }

        /**
         * Generate a unique storage path (e.g., "12/550e8400-e29b-...") and a signed upload URL
         */
        $path = $user->getKey().'/'.Str::uuid();
        $url = $images->temporaryUploadUrl($path, $validated['mime']);
        $request->session()->put('profile_uploads.'.$slot, [
            'user_id' => $user->getKey(),
            'path' => $path,
            'mime' => $validated['mime'],
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);

        /**
         * Send the temporary upload URL back to frontend JS as JSON so it can PUT the file there
         */
        return response()->json(['url' => $url]);
    }

    /**
     * Summary of store
     * 
     * @param Request $request
     * @param ProfileImages $images
     * @return RedirectResponse
     */
    public function store(Request $request, ProfileImages $images): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        /**
         * Defines validation rules for the social links: only known platforms are allowed
         * (Base on the declared SOCIAL_PLATFORMS array at the top of this file),
         * and email must be an email, others a URL
        */
        $socialRules = [
            'socials' => ['required', 'array:'.implode(',', array_keys(self::SOCIAL_PLATFORMS))],
        ];

        /**
         * Add new keys to $socialRules
        */
        foreach (array_keys(self::SOCIAL_PLATFORMS) as $platform) {
            $socialRules['socials.'.$platform] = $platform === 'email'
                ? ['nullable', 'email', 'max:2048']
                : ['nullable', 'url', 'max:2048'];
        }

        /**
         * Upload image to staging bucket, rebuilt as file by the ProcessProfileUploads middleware
        */
        $stagedFiles = $request->attributes->get('profile_staged_files', []);

        /**
         * Defines rules for validation of student profile
         * 
         * Rule::in([BSCS-2A]) ensures that the block is BSCS-2A,
         * It might be configured later if application would expand
        */
        $validationRules = [
            'name' => ['required', 'string', 'max:255'],
            'block' => ['required', Rule::in(['BSCS-2A'])],

            'bio' => ['nullable', 'string', 'max:2000'],
            'project_description' => ['required', 'string', 'max:2000'],

            'portfolio_repository_url' => ['required', 'url:https', 'max:2048', 'regex:~\Ahttps://github\.com/[a-zA-Z0-9][a-zA-Z0-9-]{0,38}/[a-zA-Z0-9_.-]+/?\z~i'],
            'portfolio_site_url' => ['required', 'url:http,https', 'max:2048'],

            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ...$socialRules,
        ];

        /**
         * Validate for each image (max 2048 KB or 2MB)
         */
        foreach (['desktop_1', 'desktop_2', 'desktop_3', 'desktop_4', 'desktop_5', 'desktop_6'] as $slot) {
            $validationRules['previews.'.$slot] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        }

        /** 
         * Staged files are merged in so they are validated like normal uploads
        */
        $validated = Validator::make(array_replace_recursive(
            $request->all(), $stagedFiles), 
            $validationRules, 
            ['portfolio_repository_url.regex' => 'Enter a GitHub repository URL, such as https://github.com/user/repository.',
        ])->validate();

        $previousPhoto = $user->profile_photo_path;
        $newPhoto = null;
        $newFiles = [];      
        $replacedFiles = []; 
        $newPreviews = [];  

        try {
            /**
             * Prefer the staged file from middleware, otherwise the normal form upload
             */
            $photo = $stagedFiles['profile_photo'] ?? $request->file('profile_photo');

            if ($photo !== null) {
                $newPhoto = $images->store($photo, 'profile-pictures');

                $newFiles[] = $newPhoto;

                if ($previousPhoto !== null) {
                    $replacedFiles[] = $previousPhoto;
                }
            }

            /**
             * For each desktop preview slot that has a new image, upload it to the 
             * "preview-pictures" folder in the bucket
             */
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
                
                /**
                 * Keep existing previews and overwrite only the slots that got a new image
                 */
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

                    /**
                     * A filled link is saved; otherwiese, it is remove.
                     */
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
        } 
        catch (Throwable $exception) {
            
            /**
             * If saving failed, we remove the files uploaded so no files in bucket is weird 
             * (Like no owner, not connected to anyone, basically a file to be deleted as in takes space)
             */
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

        /**
         * Delete the Image that we replaced, to save space
         */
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
