<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureMfaVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if (! $user) {
            return $next($request);
        }

        if (! $user->mfa_enabled) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'يجب إعداد التحقق الثنائي أولاً.'], 403);
            }

            return redirect()->route('admin.mfa.setup');
        }

        if ((int) $request->session()->get('mfa_verified_for_user_id') !== (int) $user->id) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'مطلوب التحقق الثنائي (MFA).'], 403);
            }

            return redirect()->route('admin.mfa.challenge');
        }

        return $next($request);
    }
}
