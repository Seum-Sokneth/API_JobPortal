<?php

namespace App\Http\Controllers;

use App\Models\SeekersProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SeekersController extends Controller
{
    public function showOwnProfile(Request $request): JsonResponse
    {
        $profile = $request->user()->seekerProfile;

        if ($profile === null) {
            return response()->json(['message' => 'Seeker profile not found'], 404);
        }

        return response()->json(['data' => $profile]);
    }

    public function updateOwnProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->seekerProfile;

        if ($profile === null) {
            return response()->json(['message' => 'Seeker profile not found'], 404);
        }

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'min:2', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
                Rule::unique('seekers_profiles', 'email')->ignore($profile->id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'profile_image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $previousImagePath = $profile->getRawOriginal('profile_image');

        if ($request->hasFile('profile_image')) {
            $imagePath = $request->file('profile_image')->storePublicly('seeker_profiles', 'public');

            if ($imagePath === false) {
                return response()->json(['message' => 'Profile image could not be stored'], 500);
            }

            $validated['profile_image'] = $imagePath;
        }

        $user->update([
            'name' => $validated['fullname'],
            'email' => $validated['email'],
        ]);

        $profileUpdates = [
            'fullname' => $validated['fullname'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? '',
        ];

        if (isset($validated['profile_image'])) {
            $profileUpdates['profile_image'] = $validated['profile_image'];
        }

        $profile->update($profileUpdates);

        if ($request->hasFile('profile_image') && $previousImagePath !== null) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return response()->json([
            'message' => 'Seeker profile updated successfully',
            'data' => $profile->refresh(),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:255'],
        ]);

        $seekers = SeekersProfile::query()
            ->when(isset($validated['q']), function ($query) use ($validated): void {
                $query->where('fullname', 'like', '%'.$validated['q'].'%')
                    ->orWhere('email', 'like', '%'.$validated['q'].'%');
            })
            ->latest()
            ->get();

        return response()->json($seekers);
    }

    public function index()
    {
        return response()->json(SeekersProfile::all(), 200);
    }

    public function show($id)
    {

        $seeker = SeekersProfile::find($id);
        if (! $seeker) {
            return response()->json([
                'message' => 'Seeker not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Seeker found successfully',
            'data' => $seeker,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'fullname' => 'required|string|max:255',
            'email' => 'required|email|unique:seekers_profiles,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:20',
        ]);

        $seeker = SeekersProfile::create($validated);

        return response()->json([
            'message' => 'Seeker created successfully',
            'data' => $seeker,
        ], 201);
    }

    public function update(Request $request, $id)
    {

        $seeker = SeekersProfile::find($id);

        if (! $seeker) {
            return response()->json([
                'message' => 'Seeker not found',
            ], 404);
        }

        $validated = $request->validate([
            'fullname' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:seekers_profiles,email,'.$id,
            'password' => 'sometimes|required|string|min:6',
            'phone' => 'nullable|string|max:20',
        ]);

        $seeker->update($validated);

        return response()->json([
            'message' => 'Seeker updated successfully',
            'data' => $seeker,
        ], 200);
    }

    public function destroy($id)
    {
        $seeker = SeekersProfile::find($id);

        if (! $seeker) {
            return response()->json([
                'message' => 'Seeker not found',
            ], 404);
        }

        $seeker->delete();

        return response()->json([
            'message' => 'Seeker deleted successfully',
        ], 200);
    }
}
