<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Cart\MergeGuestCartAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, MergeGuestCartAction $mergeGuestCart): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $mergedCart = null;
        if ($request->user()->role === UserRole::CUSTOMER->value && $request->session()->get('guest_cart.items', []) !== []) {
            $token = $request->session()->get('guest_cart.token') ?? (string) Str::uuid();
            $request->session()->put('guest_cart.token', $token);

            try {
                $mergedCart = $mergeGuestCart->execute((int) $request->user()->id, $token, $request->session()->get('guest_cart.items', []));
                $request->session()->forget(['guest_cart.items', 'guest_cart.token']);
            } catch (ValidationException $exception) {
                return redirect()->route('guest.cart.index')->withErrors($exception->errors());
            }
        }

        if (in_array($request->user()->role, [UserRole::ADMIN->value, UserRole::OWNER->value], true)) {
            $request->session()->forget('url.intended');

            return redirect()->route('admin.dashboard');
        }

        $intended = $request->session()->get('url.intended');
        if ($mergedCart && parse_url($intended ?? '', PHP_URL_PATH) === route('guest.cart.checkout', absolute: false)) {
            $request->session()->forget('url.intended');

            return redirect()->route('user.checkout', $mergedCart->id);
        }

        if ($mergedCart && ! $intended) {
            return redirect()->route('user.cart')->with('success', 'تم دمج سلة الزائر مع سلتك.');
        }

        return redirect()->intended(route('index', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
