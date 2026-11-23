<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
            'device_name' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $user = User::query()
            ->with(['role', 'member'])
            ->where('email', $validated['email'])
            ->first();
        $role = $user?->role?->slug;
        $hasValidRole = in_array($role, ['admin', 'petugas', 'anggota'], true);
        $hasActiveMemberProfile = $role !== 'anggota' || $user?->member?->status === 'active';

        if (
            $user === null
            || ! Hash::check($validated['password'], $user->password)
            || ! $user->is_active
            || ! $hasValidRole
            || ! $hasActiveMemberProfile
        ) {
            return response()->json([
                'message' => 'Email atau kata sandi tidak valid, atau akun tidak aktif.',
            ], 401);
        }

        if ($request->attributes->get('sanctum') === true) {
            Auth::guard('web')->login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return response()->json([
                'data' => [
                    'authenticated' => true,
                    'user' => UserResource::make($user)->resolve($request),
                ],
            ]);
        }

        $expiresAt = now()->addMinutes(config('sanctum.expiration'));
        $token = $user->createToken(
            $validated['device_name'] ?? 'SIPERPUS API',
            ['*'],
            $expiresAt,
        );

        return response()->json([
            'data' => [
                'access_token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toIso8601String(),
                'user' => UserResource::make($user)->resolve($request),
            ],
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $currentAccessToken = $request->user()->currentAccessToken();

        if ($currentAccessToken instanceof PersonalAccessToken) {
            $currentAccessToken->delete();
        } elseif ($request->hasSession() && Auth::guard('web')->check()) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'Sesi API berhasil diakhiri.',
        ]);
    }
}
