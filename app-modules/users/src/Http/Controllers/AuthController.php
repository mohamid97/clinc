<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Users\Actions\LoginUser;
use Modules\Users\Actions\LogoutUser;
use Modules\Users\Actions\RegisterUser;
use Modules\Users\Http\Requests\LoginUserRequest;
use Modules\Users\Http\Requests\RegisterUserRequest;
use Modules\Users\Http\Resources\UserResource;
use Modules\Users\Models\User;

class AuthController
{
    public function register(RegisterUserRequest $request, RegisterUser $registerUser): JsonResponse
    {
        $validated = $request->validated();
        $user = $registerUser->handle(
            $validated['name'],
            $validated['email'],
            $validated['phone'] ?? null,
            $validated['password'],
        );

        return $this->tokenResponse($user, $user->createToken('api')->plainTextToken, 201);
    }

    public function login(LoginUserRequest $request, LoginUser $loginUser): JsonResponse
    {
        $validated = $request->validated();
        $authenticatedUser = $loginUser->handle($validated['email'], $validated['password']);

        return $this->tokenResponse($authenticatedUser['user'], $authenticatedUser['token']);
    }

    public function logout(Request $request, LogoutUser $logoutUser): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $logoutUser->handle($user);

        return response()->json(['message' => 'Logged out.']);
    }

    private function tokenResponse(User $user, string $token, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], $status);
    }
}
