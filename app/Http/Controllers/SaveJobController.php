<?php

namespace App\Http\Controllers;

use App\Models\JobPost;
use App\Models\SaveJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaveJobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $savedJobs = SaveJob::query()
            ->with(['job.company', 'job.department'])
            ->where('user_id', $request->user()->id)
            ->whereHas('job', fn ($query) => $query->where('status', 'published'))
            ->latest()
            ->get();

        return response()->json($savedJobs);
    }

    public function store(Request $request): JsonResponse
    {

        $validated = $request->validate([
            'job_id' => ['required', 'integer', 'exists:job_post,id'],
        ]);

        $isPublished = JobPost::query()
            ->whereKey($validated['job_id'])
            ->where('status', 'published')
            ->exists();
        if (! $isPublished) {
            return response()->json(['message' => 'Only published jobs can be saved.'], 422);
        }

        $saveJob = SaveJob::query()->firstOrCreate([
            'user_id' => $request->user()->id,
            'job_id' => $validated['job_id'],
        ]);
        $saveJob->load(['job.company', 'job.department']);

        return response()->json([
            'message' => 'Job saved successfully.',
            'data' => $saveJob,
        ], $saveJob->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $saveJob = SaveJob::query()
            ->with(['job.company', 'job.department'])
            ->where('user_id', $request->user()->id)
            ->find($id);
        if ($saveJob === null) {
            return response()->json([
                'message' => 'Saved job not found.',
            ], 404);
        }

        return response()->json($saveJob);
    }

    public function update(Request $request, int $id): JsonResponse
    {

        $saveJob = SaveJob::query()->find($id);
        if ($saveJob === null) {
            return response()->json(['message' => 'Saved job not found.'], 404);
        }
        $validated = $request->validate([
            'user_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
            'job_id' => ['sometimes', 'required', 'integer', 'exists:job_post,id'],
        ]);

        $saveJob->update($validated);

        return response()->json([
            'message' => 'Saved job updated successfully.',
            'data' => $saveJob->refresh(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $saveJob = SaveJob::query()
            ->where('user_id', $request->user()->id)
            ->find($id);

        if ($saveJob === null) {
            return response()->json(['message' => 'Saved job not found.'], 404);
        }

        $saveJob->delete();

        return response()->json(null, 204);
    }
}
