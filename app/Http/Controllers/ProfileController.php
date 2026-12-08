<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user()->load('business');

        return view('profile.show', compact('user'));
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = auth()->user();

        $user->update([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'pincode' => $request->pincode,
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $path = $request->file('avatar')->store('profile-photos', 'public');
            $this->mirrorPublicStorageFile($path);
            $user->update(['profile_photo_path' => $path]);
        }

        return back()->with('success', 'Profile updated successfully.');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        // The User model's "hashed" cast hashes this value exactly once.
        $user->forceFill([
            'password' => $validated['password'],
        ])->save();

        // Keep the current browser authenticated after the password hash changes.
        $request->session()->regenerate();
        $request->session()->put(
            'password_hash_'.Auth::getDefaultDriver(),
            $user->getAuthPassword()
        );

        return redirect()
            ->route('profile.show')
            ->with('success', 'Password changed successfully.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        return $this->password($request);
    }

    protected function mirrorPublicStorageFile(string $path): void
    {
        $publicStoragePath = public_path('storage');

        if (is_link($publicStoragePath) || ! Storage::disk('public')->exists($path)) {
            return;
        }

        $targetPath = public_path('storage/' . $path);
        File::ensureDirectoryExists(dirname($targetPath));
        File::copy(storage_path('app/public/' . $path), $targetPath);
    }
}
