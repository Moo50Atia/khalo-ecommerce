<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks suspended accounts immediately and invalidates their active session (TC-19).
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->status !== 'active' || $user->suspended_at !== null)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'This account is suspended.'], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'تم إيقاف هذا الحساب. يرجى التواصل مع الإدارة.',
            ]);
        }

        return $next($request);
    }
}
