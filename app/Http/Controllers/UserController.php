<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::all(), 200);

    }

    public function show(int $id): JsonResponse
    {
        $user = User::find($id);
        if (! $user) {
            return response()->json([
                'message' => 'User Not Found',
            ], 404);
        }

        return response()->json([
            'message' => 'User Found Successfully',
            'data' => $user,
        ], 200);
    }

    public function destroy(int $id): JsonResponse
    {
        $user = User::find($id);
        if (! $user) {
            return response()->json([
                'message' => 'User Not Found',
            ], 404);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'User Deleted Successfully',
        ], 200);
    }
}
