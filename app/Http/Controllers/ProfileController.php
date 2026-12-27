<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\ProfileAddressUpdateRequest;
use App\Http\Requests\Profile\UpdatePersonalInfoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {

        return view('profile.edit', [
            'user' => $request->user(),
            'address' => $request->user()->addresses()->oldest('id')->first(),

        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function updateAddress(ProfileAddressUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Staff cities determine authorization and cannot be self-assigned.
        abort_unless($user->role === 'user', 403);
        $address = $user->addresses()->oldest('id')->firstOrNew();
        $address->fill($request->validated());
        $user->addresses()->save($address);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updatePersonal(UpdatePersonalInfoRequest $request): RedirectResponse
    {
        $user = $request->user();

        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        abort_unless(in_array($user->role, ['user', 'vendor'], true), 403);

        if ($user->orders()->exists()) {
            return back()->withErrors([
                'password' => 'لا يمكن حذف الحساب لوجود طلبات مرتبطة به. يرجى التواصل مع الإدارة.',
            ], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
