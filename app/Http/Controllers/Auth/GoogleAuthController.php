<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Verify a Google ID token and issue a Sanctum token for a seeker or employer.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string'],
            'role' => ['required', 'in:seeker,employer'],
        ]);

        $googleResponse = Http::acceptJson()
            ->timeout(10)
            ->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $validated['id_token'],
            ]);

        if (! $googleResponse->successful()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Google ID token.',
            ], 401);
        }

        $googleUser = $googleResponse->json();

        if (($googleUser['aud'] ?? null) !== config('services.google.client_id')
            || ($googleUser['email_verified'] ?? null) !== 'true'
            || empty($googleUser['sub'])
            || empty($googleUser['email'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Google account could not be verified.',
            ], 401);
        }

        $user = User::query()
            ->where('google_id', $googleUser['sub'])
            ->orWhere('email', $googleUser['email'])
            ->first();

        if ($user !== null && $user->role !== $validated['role']) {
            return response()->json([
                'status' => 'error',
                'message' => 'This account is registered with a different role.',
            ], 403);
        }

        if ($user === null) {
            $user = User::create([
                'name' => $googleUser['name'] ?? $googleUser['email'],
                'email' => $googleUser['email'],
                'google_id' => $googleUser['sub'],
                'password' => Hash::make(Str::random(32)),
                'role' => $validated['role'],
            ]);
        } elseif ($user->google_id === null) {
            $user->google_id = $googleUser['sub'];
            $user->save();
        }

        $token = $user->createToken('google-auth')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'User logged in successfully.',
            'data' => $user,
            'token' => $token,
        ]);
    }

    // Redirect user to Google
    public function redirect()
    {
        return Socialite::driver('google')
            ->stateless()
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    // Handle Google callback
    public function callback()
    {
        $googleUser = Socialite::driver('google')->stateless()->user();

        // Verify Google's email
        if (! ($googleUser->user['verified_email'] ?? false)) {
            return response()->json([
                'message' => 'Google email is not verified.',
            ], 403);
        }

        // Find existing user by Google ID or email
        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user) {
            // Link Google account to existing account
            if (! $user->google_id) {
                $user->google_id = $googleUser->getId();
                $user->save();
            }
        } else {
            // Create new account
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => Hash::make(Str::random(32)),
                'role' => 'seeker',
            ]);
        }

        // Generate Sanctum token
        $token = $user->createToken('google-auth')->plainTextToken;

        // Redirect to React frontend
        return redirect(
            config('app.frontend_url', env('FRONTEND_URL'))
            .'/google-callback#token='.urlencode($token)
        );
    }
}
