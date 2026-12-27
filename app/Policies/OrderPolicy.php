<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrderPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isAccountActive() && in_array($user->role, ['user', 'admin', 'superadmin'], true);
    }

    public function view(User $user, Order $order): bool
    {
        if (! $user->isAccountActive()) {
            return false;
        }

        if (in_array($user->role, ['admin', 'superadmin'], true)) {
            return Order::query()->forAdmin($user)->whereKey($order->id)->exists();
        }

        return $user->role === 'user' && $user->id === $order->user_id;
    }

    public function create(User $user): bool
    {
        return $user->isAccountActive() && $user->role === 'user';
    }

    public function update(User $user, Order $order): bool
    {
        // Submitted orders change only through the lifecycle actions.
        return $user->isAccountActive() && $user->role === 'user'
            && $user->id === $order->user_id && ! $order->isSubmitted();
    }

    public function delete(User $user, Order $order): bool
    {
        // Submitted orders can never be permanently deleted by any role (TC-22).
        return false;
    }
}
