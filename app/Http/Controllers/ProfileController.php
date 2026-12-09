<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdateAvatarRequest;
use App\Services\UserAvatarService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'nim_nip' => $data['nim_nip'],
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Update the user's profile picture.
     *
     * Berkas divalidasi oleh UpdateAvatarRequest, lalu di-re-encode menjadi
     * WebP oleh UserAvatarService sebelum disimpan.
     */
    public function updateAvatar(UpdateAvatarRequest $request, UserAvatarService $avatarService): RedirectResponse
    {
        $user = $request->user();
        $file = $request->file('avatar');

        abort_unless($user !== null && $file instanceof UploadedFile, 422);

        $avatarService->replaceAvatar($user, $file);

        return Redirect::route('profile.edit')->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $avatarPath = $user->avatar_path;

        $user->delete();

        if (is_string($avatarPath) && str_starts_with($avatarPath, 'avatars/')) {
            try {
                Storage::disk(UserAvatarService::DISK)->delete($avatarPath);
            } catch (Throwable) {
                // Pembersihan berkas bersifat best-effort; akun tetap terhapus.
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
