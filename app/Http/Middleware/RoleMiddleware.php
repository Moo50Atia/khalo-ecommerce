<?php

namespace App\Http\Middleware;

use App\Traits\AdminScopeable;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $staff = $role === 'admin' && $user->role === 'superadmin';
        abort_unless($user->status === 'active' && ($staff || $user->role === $role), 403);

        // Direct record URLs must enforce the same city limits as the list.
        if ($role === 'admin') {
            foreach ($request->route()->parameters() as $record) {
                if ($record instanceof Model &&
                    in_array(AdminScopeable::class, class_uses_recursive($record), true)) {
                    abort_unless($record->newQuery()->forAdmin($user)->whereKey($record->getKey())->exists(), 404);
                }
            }
        }

        return $next($request);
    }
}
