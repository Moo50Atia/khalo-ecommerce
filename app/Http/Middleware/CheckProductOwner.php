<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckProductOwner
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $product = $request->route('product'); // Route Model Binding

        if (
            ! $product ||
            ! Auth::check() ||
            (
                ! in_array(Auth::user()->role, ['admin', 'super_admin']) &&
                (
                    ! Auth::user()->vendor ||
                    $product->vendor_id !== Auth::user()->vendor->id
                )
            )
        ) {
            abort(403);
        }

        return $next($request);
    }
}
