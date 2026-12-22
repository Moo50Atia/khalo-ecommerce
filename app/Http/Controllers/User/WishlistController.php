<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    public function __construct(
        protected UserRepositoryInterface $userRepository,
    ) {}

    public function index()
    {
        $wishlists = $this->userRepository->getWishlist(Auth::id());

        return view('user.wishlist', compact('wishlists'));
    }

    public function destroy(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $this->userRepository->removeFromWishlist(Auth::id(), $data['product_id']);

        return redirect()->route('user.wishlist');
    }
}
