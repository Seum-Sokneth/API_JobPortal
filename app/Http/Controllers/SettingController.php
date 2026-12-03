<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        return response()->json(Setting::first());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'website' => 'nullable|url|max:255',
            'telegram' => 'nullable|string|max:255',
            'facebook' => 'nullable|string|max:255',
            'github' => 'nullable|string|max:255',
            'linkedin' => 'nullable|string|max:255',
            'tiktok' => 'nullable|string|max:255',
        ]);

        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('setting_logos', 'public');
            if ($logoPath === false) {
                return response()->json(['message' => 'Logo file could not be stored'], 500);
            }
            $validated['logo'] = $logoPath;
        }

        $settings = Setting::create($validated);

        return response()->json($settings, 201);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'title' => 'sometimes|nullable|string|max:255',
            'logo' => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'website' => 'sometimes|nullable|url|max:255',
            'telegram' => 'sometimes|nullable|string|max:255',
            'facebook' => 'sometimes|nullable|string|max:255',
            'github' => 'sometimes|nullable|string|max:255',
            'linkedin' => 'sometimes|nullable|string|max:255',
            'tiktok' => 'sometimes|nullable|string|max:255',
        ]);

        $settings = Setting::first();
        if (! $settings) {
            return response()->json(['message' => 'Settings not found'], 404);
        }

        $previousLogoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('setting_logos', 'public');
            if ($logoPath === false) {
                return response()->json(['message' => 'Logo file could not be stored'], 500);
            }
            $previousLogoPath = $settings->getRawOriginal('logo');
            $validated['logo'] = $logoPath;
        }

        $settings->update($validated);

        if ($previousLogoPath) {
            Storage::disk('public')->delete($previousLogoPath);
        }

        return response()->json($settings);
    }

    public function destroy()
    {
        $settings = Setting::first();
        if (! $settings) {
            return response()->json(['message' => 'Settings not found'], 404);
        }

        $logoPath = $settings->getRawOriginal('logo');
        $settings->delete();

        if ($logoPath) {
            Storage::disk('public')->delete($logoPath);
        }

        return response()->json(['message' => 'Settings deleted successfully']);
    }
}
