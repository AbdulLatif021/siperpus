<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $isActive = $user?->is_active && $user->role !== null;

        if ($isActive && $user->role->slug === 'anggota') {
            $isActive = $user->member()->where('status', 'active')->exists();
        }

        if (! $isActive) {
            $currentAccessToken = $user?->currentAccessToken();

            if ($currentAccessToken instanceof PersonalAccessToken) {
                $currentAccessToken->delete();
            }

            if ($request->hasSession() && Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Akun tidak aktif atau tidak memiliki profil yang valid.',
                ], 403);
            }

            return to_route('login')->withErrors([
                'email' => 'Akun tidak aktif atau tidak memiliki profil yang valid.',
            ]);
        }

        $user->loadMissing('role.permissions');

        return $next($request);
    }
}
