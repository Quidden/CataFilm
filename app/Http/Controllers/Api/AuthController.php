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

class AuthController extends Controller{

    /**
     * @OA\Post(
     *     path="/api/register",
     *     operationId="authRegister",
     *     tags={"Auth"},
     *     summary="Register a user",
     *     description="Creates an account. Sign in using /api/login to obtain an access token.",
     *     security={},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"username", "email", "password", "password_confirmation"},
     *             @OA\Property(property="username", type="string", maxLength=255, example="film_fan"),
     *             @OA\Property(property="email", type="string", format="email", maxLength=255, example="user@example.com"),
     *             @OA\Property(property="password", type="string", format="password", minLength=8, writeOnly=true, example="CataFilmPass123!"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", writeOnly=true, description="Must match password.", example="CataFilmPass123!")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Account created",
     *         @OA\JsonContent(
     *             type="object",
     *             required={"message"},
     *             @OA\Property(property="message", type="string", example="Registration successful")
     *         )
     *     ),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError")
     * )
     */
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

    /**
     * @OA\Post(
     *     path="/api/login",
     *     operationId="authLogin",
     *     tags={"Auth"},
     *     summary="Sign in and create an access token",
     *     description="Returns auth_token. Send it in the Authorization header as Bearer TOKEN for protected requests.",
     *     security={},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"email", "password"},
     *             @OA\Property(property="email", type="string", format="email", maxLength=255, example="user@example.com"),
     *             @OA\Property(property="password", type="string", format="password", writeOnly=true, example="CataFilmPass123!")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Access token created",
     *         @OA\JsonContent(
     *             type="object",
     *             required={"auth_token"},
     *             @OA\Property(property="auth_token", type="string", description="Sanctum personal access token.", example="1|example-sanctum-token")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Invalid email or password",
     *         @OA\JsonContent(
     *             type="object",
     *             required={"message"},
     *             @OA\Property(property="message", type="string", example="Invalid credentials")
     *         )
     *     ),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError")
     * )
     */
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

    /**
     * @OA\Post(
     *     path="/api/logout",
     *     operationId="authLogout",
     *     tags={"Auth"},
     *     summary="Sign out from all devices",
     *     description="Revokes all access tokens belonging to the current user, including the token used for this request.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="All access tokens revoked",
     *         @OA\JsonContent(
     *             type="object",
     *             required={"message"},
     *             @OA\Property(property="message", type="string", example="Logout successful")
     *         )
     *     ),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthenticated")
     * )
     */
    public function logout(): JsonResponse
    {
        auth()->user()->tokens()->delete();
        return response()->json([
            'message' => 'Logout successful',
        ], 200);
    }

    /**
     * @OA\Patch(
     *     path="/api/change_pass",
     *     operationId="authChangePassword",
     *     tags={"Auth"},
     *     summary="Change the current user's password",
     *     description="Requires the current password. On success all access tokens are revoked; sign in again to obtain a new token.",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"current_password", "new_password", "new_password_confirmation"},
     *             @OA\Property(property="current_password", type="string", format="password", writeOnly=true, example="CataFilmPass123!"),
     *             @OA\Property(property="new_password", type="string", format="password", minLength=8, writeOnly=true, example="NewCataFilmPass123!"),
     *             @OA\Property(property="new_password_confirmation", type="string", format="password", writeOnly=true, description="Must match new_password.", example="NewCataFilmPass123!")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Password changed and all access tokens revoked",
     *         @OA\JsonContent(
     *             type="object",
     *             required={"message"},
     *             @OA\Property(property="message", type="string", example="Password changed successfully")
     *         )
     *     ),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthenticated"),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError")
     * )
     */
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

    /**
     * @OA\Get(
     *     path="/api/me",
     *     operationId="authMe",
     *     tags={"Auth"},
     *     summary="Get the current user",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Authenticated user profile",
     *         @OA\JsonContent(
     *             type="object",
     *             required={"user"},
     *             @OA\Property(property="user", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthenticated")
     * )
     */
    public function me(): JsonResponse{
        return response()->json([
            'user' => auth()->user(),
        ], 200);
    }

}
