<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts sensitive store-owner operations strictly to the Owner role (TC-21).
 */
class RequireOwnerRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->status === 'active' && $user->role === UserRole::OWNER->value,
            403,
            'Owner permissions are required for this operation.',
        );

        return $next($request);
    }
}
