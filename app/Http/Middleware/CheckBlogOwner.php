<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckBlogOwner
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $blog = $request->route('blog'); // Route Model Binding

        if (! $blog || $blog->author_id !== Auth::id()) {
            abort(403);
        }

        return $next($request);
    }
}
