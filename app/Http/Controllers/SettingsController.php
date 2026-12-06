<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Services\ProfileImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Updates the logged-in user's account name and email.
     * If the email changes, resets email verification so they have to verify the new address.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        /**
         * If Fortify is configured to force lowercase emails (which it is)
         * convert the typed email to lowercase before validating
         * 
         * Fortify is at App\Providers and is named FortifyServiceProvider.php
         */
        if (config('fortify.lowercase_usernames') && is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }

        /**
         * Validate inputs using rules from ProfileValidationRules trait (ignores current $user->id for unique email check)
         * 
         * ProfileValidationRules is at App\Concerns and is named ProfileValidationRules.php
         */
        $validated = $request->validate($this->profileRules($user->id));

        /**
         * Load the validated values onto the $user model in memory (does NOT hit the DB yet)
         */
        $user->fill($validated);

        /**
         * Check if the 'email' column was actually modified compared to what was in the DB
         */
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        /**
         * Redirect with the corresponding status
         */
        return redirect()->route('profile.edit')->with('status', __('Profile updated.'));
    }

    /**
     * updatePassword: Verifies the user's old password and saves a new password.
     * @param Request $request
     * @return RedirectResponse
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /**
         * Validates old password and new password using rules from PasswordValidationRules trait
         * 
         * PasswordValidationRules is at App\Concerns and is named PasswordValidationRules.php
         */
        $validated = $request->validate([
            'current_password' => $this->currentPasswordRules(),
            'password' => $this->passwordRules(),
        ]);

        /**
         * Updates it and return status
         */
        $request->user()->update(['password' => $validated['password']]);
        return redirect()->route('security.edit')->with('status', __('Password updated.'));
    }

    /**
     * Lets a user permanently delete their own account, logs them out,
     * destroys their session, and deletes their uploaded images from storage.
     *
     * @param Request $request
     * @param ProfileImages $images
     * @return RedirectResponse
     */
    public function deleteAccount(Request $request, ProfileImages $images): RedirectResponse
    {
        /**
         * Validate their password, storing any validation errors under a named bag ('deleteAccount')
         * so errors show up inside the delete-account modal instead of other forms on the page
         */
        $request->validateWithBag('deleteAccount', [
            'password' => $this->currentPasswordRules()
        ]);

        $user = $request->user();

        /**
         * Collect all preview image paths from the user's projects before deleting the user
         */
        $projectImages = [];
        foreach ($user->projects as $project) {
            array_push($projectImages, ...array_values($project->preview_images ?? []));
        }
 
        /**
         * Log the user out, wipe their session data, and regenerate the CSRF token for security
         */
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        /**
         * Delete their data and redirect them
         */
        $user->delete();
        $images->deleteMany($projectImages);
        return redirect('/');
    }
}
