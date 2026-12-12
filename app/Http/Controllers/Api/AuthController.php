<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangePasswordRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use OpenApi\Annotations as OA;

/**
 * @OA\Post(
 *     path="/api/login",
 *     tags={"Auth"},
 *     summary="Check email and password",
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"email", "password"},
 *             @OA\Property(
 *                 property="email",
 *                 type="string",
 *                 format="email",
 *                 example="user@example.com"
 *             ),
 *             @OA\Property(
 *                 property="password",
 *                 type="string",
 *                 format="password",
 *                 example="password"
 *             )
 *         )
 *     ),
 *     @OA\Response(response=200, description="Credentials are valid"),
 *     @OA\Response(response=401, description="Invalid credentials"),
 *     @OA\Response(response=422, description="Validation error")
 * )
 */

class AuthController extends Controller{

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($data['password'] !== $data['password_confirmation']) {
            return response()->json([
                'message' => 'Passwords do not match',
            ], 422);
        }
        $user = User::create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password']
        ]);

        return response()->json([
            'message' => 'Registration successful',
        ], 201);
    }
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if ($user === null || !Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'auth_token' => $token
        ], 200);
    }

    public function logout(): JsonResponse
    {
        auth()->user()->tokens()->delete();
        return response()->json([
            'message' => 'Logout successful',
        ], 200);
    }

    public function change_pass(ChangePasswordRequest $request): JsonResponse
    {
        if (!Hash::check($request->current_password, auth()->user()->password)) {
            return response()->json([
                'message' => 'Invalid current password',
            ], 422);
        }
        if ($request->new_password !== $request->new_password_confirmation) {
            return response()->json([
                'message' => 'Passwords do not match',
            ], 422);
        }
        $user = auth()->user();
        $user->password = $request->new_password;
        $user->save();

        auth()->user()->tokens()->delete();

        return response()->json([
            'message' => 'Password changed successfully',
        ], 200);
    }

    public function me(): JsonResponse{
        return response()->json([
            'user' => auth()->user(),
        ], 200);
    }

}
