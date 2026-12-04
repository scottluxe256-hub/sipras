<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $layout = $user->isSuperAdmin()
            ? 'layouts.admin'
            : ($user->isTechnician() ? 'layouts.technician' : 'layouts.user');

        return view('profile.edit', [
            'user' => $user,
            'layout' => $layout,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $profilePhoto = $validated['profile_photo'] ?? null;
        unset($validated['profile_photo']);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $oldPhotoPath = $user->profile_photo_path;

        if ($profilePhoto) {
            $user->profile_photo_path = $profilePhoto->store('profile-photos', 'public');
        }

        $user->save();

        if ($profilePhoto && $oldPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updateNotificationPreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notify_email_enabled' => ['nullable', 'boolean'],
        ]);
        $user = $request->user();
        $user->update([
            'notify_email_enabled' => (bool) ($validated['notify_email_enabled'] ?? false),
        ]);

        return Redirect::route('profile.edit')->with('status', 'notification-preferences-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->complaints()->exists()) {
            return Redirect::back()->withErrors([
                'password' => 'Akun dengan riwayat pengaduan tidak dapat dihapus.',
            ], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
