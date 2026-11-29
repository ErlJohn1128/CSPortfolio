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

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (config('fortify.lowercase_usernames') && is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }

        $validated = $request->validate($this->profileRules($user->id));
        $user->fill($validated);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return redirect()->route('profile.edit')->with('status', __('Profile updated.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => $this->currentPasswordRules(),
            'password' => $this->passwordRules(),
        ]);
        $request->user()->update(['password' => $validated['password']]);

        return redirect()->route('security.edit')->with('status', __('Password updated.'));
    }

    public function deleteAccount(Request $request, ProfileImages $images): RedirectResponse
    {
        $request->validateWithBag('deleteAccount', ['password' => $this->currentPasswordRules()]);
        $user = $request->user();
        $projectImages = [];
        foreach ($user->projects as $project) {
            array_push($projectImages, ...array_values($project->preview_images ?? []));
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $user->delete();
        $images->deleteMany($projectImages);

        return redirect('/');
    }
}
