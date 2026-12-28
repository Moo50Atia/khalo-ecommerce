<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Cart\MergeGuestCartAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegistarRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(RegistarRequest $request, MergeGuestCartAction $mergeGuestCart): RedirectResponse
    {

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->input('phone'),
            'role' => 'user',
            'status' => 'active',
        ]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        $mergedCart = null;
        if ($request->session()->get('guest_cart.items', []) !== []) {
            $token = $request->session()->get('guest_cart.token') ?? (string) Str::uuid();
            $request->session()->put('guest_cart.token', $token);

            try {
                $mergedCart = $mergeGuestCart->execute((int) $user->id, $token, $request->session()->get('guest_cart.items', []));
                $request->session()->forget(['guest_cart.items', 'guest_cart.token']);
            } catch (ValidationException $exception) {
                return redirect()->route('guest.cart.index')->withErrors($exception->errors());
            }
        }

        $intended = $request->session()->get('url.intended');
        if ($mergedCart && parse_url($intended ?? '', PHP_URL_PATH) === route('guest.cart.checkout', absolute: false)) {
            $request->session()->forget('url.intended');

            return redirect()->route('user.checkout', $mergedCart->id);
        }

        if ($mergedCart && ! $intended) {
            return redirect()->route('user.cart')->with('success', 'تم حفظ منتجات سلة الزائر في سلتك.');
        }

        return redirect()->intended(route('index', absolute: false));
    }
}
