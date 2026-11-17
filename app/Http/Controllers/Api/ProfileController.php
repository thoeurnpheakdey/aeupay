<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if ($request->hasFile('photo')) {
            $oldPhoto = $user->profile_photo_path;
            $user->profile_photo_path = $request->file('photo')->store('profile-photos', 'public');
            if ($oldPhoto) {
                Storage::disk('public')->delete($oldPhoto);
            }
        }
        $user->save();

        return response()->json(['message' => 'Profile updated successfully.', 'user' => $user->fresh()]);
    }

    public function destroyPhoto(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
            $user->update(['profile_photo_path' => null]);
        }

        return response()->json(['message' => 'Profile image removed.', 'user' => $user->fresh()]);
    }

    public function photo(User $user)
    {
        abort_unless($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path), 404);

        return response()->file(Storage::disk('public')->path($user->profile_photo_path), [
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
