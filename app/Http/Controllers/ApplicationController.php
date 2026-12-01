<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\JobPost;
use App\Models\Resume;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {

        $user = $request->user();
        $applications = Application::query()

        //  Task 1: Eager load the related job post, company, seeker, and resume data to avoid N+1 query issues.
            ->with(['jobPost.company', 'seeker', 'resume'])

         // Task 2: Filter applications based on the user's role. If the user is an employer, only return applications for job posts that belong to the employer's company. If the user is a seeker, only return applications that belong to the seeker.
            ->when($user->role === 'employer', fn ($query) => $query->whereHas(
                'jobPost.company', fn ($companyQuery) => $companyQuery->where('employer_id', $user->id)
            ))
            ->when($user->role === 'seeker', fn ($query) => $query->whereHas(
                'seeker', fn ($seekerQuery) => $seekerQuery->where('user_id', $user->id)
            ))
            ->latest('applied_at')
            ->get();

        if (! in_array($user->role, ['employer', 'seeker'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($applications, 200);
    }

    public function downloadResume(Request $request, int $id)
    {
        $application = Application::query()
            ->with(['jobPost.company', 'seeker', 'resume'])
            ->find($id);

        if (! $application) {
            return response()->json(['message' => 'Application resume not found'], 404);
        }

        $user = $request->user();
        $canDownload = false;
        if ($user->role === 'employer') {
            $ownerId = $application->jobPost?->company?->employer_id;
            $canDownload = $ownerId !== null && (int) $ownerId === (int) $user->id;
        } elseif ($user->role === 'seeker') {
            $seekerUserId = $application->seeker?->user_id;
            $canDownload = $seekerUserId !== null && (int) $seekerUserId === (int) $user->id;
        }

        if (! $canDownload) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $path = $application->resume?->file_path ?: $application->file_path;
        if (! $path) {
            return response()->json(['message' => 'Application resume file path is empty'], 404);
        }
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return response()->json(['message' => 'Resume file not found'], 404);
        }

        return response()->download($disk->path($path), basename($path));
    }

    public function show($id)
    {
        $application = Application::find($id);
        if (! $application) {
            return response()->json([
                'message' => 'Application not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Application found',
            'data' => $application,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'seeker_id' => 'required|integer|exists:seekers_profiles,id',
            'job_post_id' => 'required|integer|exists:job_post,id',
            'resume_id' => 'required|integer|exists:resume,id',
            'cover_letter' => 'nullable|string|max:1000',
            'status' => 'sometimes|string|max:255|in:pending,accepted,rejected',
            'applied_at' => 'nullable|date',
        ]);

        $resume = Resume::query()
            ->whereKey($validated['resume_id'])
            ->where('seeker_id', $validated['seeker_id'])
            ->first();

        if (! $resume) {
            return response()->json([
                'message' => 'The selected resume does not belong to this seeker.',
            ], 422);
        }

        $isJobPostPublished = JobPost::query()

            ->whereKey($validated['job_post_id'])
            ->where('status', 'published')
            ->exists();

        if (! $isJobPostPublished) {
            return response()->json([
                'message' => 'Applications can only be submitted to approved and published job posts.',
            ], 422);
        }

        // Keep the application file path populated for clients that read it directly.
        $validated['file_path'] = $resume->file_path;
        $application = Application::create($validated);

        return response()->json([
            'message' => 'Application created successfully',
            'data' => $application,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $application = Application::find($id);

        if (! $application) {
            return response()->json([
                'message' => 'Application not found',
            ], 404);
        }

        $validated = $request->validate([
            'seeker_id' => 'sometimes|required|integer|exists:seekers_profiles,id',
            'job_post_id' => 'sometimes|required|integer|exists:job_post,id',
            'resume_id' => 'sometimes|required|integer|exists:resume,id',
            'cover_letter' => 'nullable|string|max:1000',
            'status' => 'sometimes|required|string|max:255|in:pending,accepted,rejected',
            'applied_at' => 'nullable|date',
        ]);

        if (isset($validated['resume_id']) || isset($validated['seeker_id'])) {
            $resumeId = $validated['resume_id'] ?? $application->resume_id;
            $seekerId = $validated['seeker_id'] ?? $application->seeker_id;
            $resume = Resume::query()
                ->whereKey($resumeId)
                ->where('seeker_id', $seekerId)
                ->first();

            if (! $resume) {
                return response()->json([
                    'message' => 'The selected resume does not belong to this seeker.',
                ], 422);
            }

            $validated['file_path'] = $resume->file_path;
        }

        $application->update($validated);

        return response()->json([
            'message' => 'Application updated successfully',
            'data' => $application,
        ], 200);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {

        $application = Application::query()
            ->with(['jobPost.company', 'resume'])
            ->find($id);

        if (! $application) {
            return response()->json([
                'message' => 'Application not found',
            ], 404);
        }

        $employerId = $application->jobPost?->company?->employer_id;

        if ($request->user()->role !== 'employer'
            || $employerId === null
            || (int) $employerId !== (int) $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $resume = $application->resume;
        $resumePath = $resume?->file_path ?: $application->file_path;
        $application->delete();

        if ($resume && ! $resume->applications()->exists()) {
            $resume->delete();
            if ($resumePath) {
                Storage::disk('local')->delete($resumePath);
            }
        }

        return response()->json([
            'message' => 'Application deleted successfully.',
        ], 200);
    }
}
