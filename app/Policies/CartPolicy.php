<?php

namespace App\Policies;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CartPolicy
{
    use HandlesAuthorization;

    public function view(User $user, Cart $cart): bool
    {
        return $user->isAccountActive() && $user->role === 'user' && $user->id === $cart->user_id;
    }

    public function update(User $user, Cart $cart): bool
    {
        return $this->view($user, $cart);
    }

    public function delete(User $user, Cart $cart): bool
    {
        return $this->view($user, $cart);
    }
}
