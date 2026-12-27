<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SubscriptionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isAccountActive() && in_array($user->role, ['admin', 'superadmin'], true);
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $this->viewAny($user) || ($user->isAccountActive() && $user->role === 'user' && $user->id === $subscription->user_id);
    }

    public function create(User $user): bool
    {
        return $user->isAccountActive() && $user->role === 'user';
    }

    public function update(User $user, Subscription $subscription): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Subscription $subscription): bool
    {
        return $this->viewAny($user);
    }
}
