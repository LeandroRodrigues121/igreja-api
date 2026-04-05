<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        if (! $request->hasSession()) {
            return ApiResponse::error(
                message: 'Stateful Sanctum SPA authentication is required.',
                code: 'stateful_auth_required',
                status: 400,
            );
        }

        $user = User::query()
            ->where('email', $credentials['email'])
            ->with('role')
            ->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password_hash)) {
            return ApiResponse::error(
                message: 'The provided credentials are invalid.',
                code: 'invalid_credentials',
                status: 422,
            );
        }

        if (! $user->is_active) {
            return ApiResponse::error(
                message: 'This user is inactive.',
                code: 'inactive_user',
                status: 403,
            );
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        $user->refresh()->load('role');

        return ApiResponse::success(
            data: [
                'user' => $this->serializeUser($user),
            ],
            message: 'Authenticated successfully.',
        );
    }

    public function logout(Request $request): JsonResponse
    {
        if (! $request->hasSession()) {
            return ApiResponse::error(
                message: 'Stateful Sanctum SPA authentication is required.',
                code: 'stateful_auth_required',
                status: 400,
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ApiResponse::success(
            message: 'Logged out successfully.',
        );
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing('role');

        return ApiResponse::success(
            data: [
                'user' => $this->serializeUser($user),
            ],
            message: 'Authenticated user loaded successfully.',
        );
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_active' => $user->is_active,
            'last_login_at' => $user->last_login_at?->toJSON(),
            'role' => $user->role === null ? null : [
                'id' => $user->role->id,
                'name' => $user->role->name,
                'description' => $user->role->description,
            ],
        ];
    }
}
