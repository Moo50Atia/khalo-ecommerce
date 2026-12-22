<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Unified admin scoping trait.
 *
 * Replaces duplicated ForAdmin scopes across Product, Order, Blog, Vendor, and User models.
 * Handles superadmin bypass, city-based filtering for admins, and deny-all for unauthorized roles.
 *
 * Usage: Add `use AdminScopeable;` to your model and implement `getAdminCityRelationPath()`.
 */
trait AdminScopeable
{
    /**
     * Define the relationship path from this model to user_addresses.city.
     *
     * Examples:
     *   Product: "vendor.user.addresses"
     *   Order:   "user.addresses"
     *   Blog:    "author.addresses"
     *   Vendor:  "user.addresses"
     *   User:    "addresses"
     */
    abstract protected function getAdminCityRelationPath(): string;

    /**
     * Scope to filter records based on admin's city.
     * Superadmins see everything. Regular admins see only records matching their city.
     * All other roles see nothing (deny-all).
     */
    #[Scope]
    protected function forAdmin(Builder $query, User $user): void
    {
        // Superadmin bypass — handles both naming conventions
        if (in_array($user->role, ['superadmin', 'super_admin'])) {
            return; // See all data
        }

        if ($user->role !== 'admin') {
            $query->whereRaw('1 = 0');

            return;
        }

        // Unassigned brand administrators retain the existing global scope.
        $cities = $user->addresses->pluck('city')->filter()->unique();
        if ($cities->isNotEmpty()) {
            $query->whereHas($this->getAdminCityRelationPath(),
                fn (Builder $addresses) => $addresses->whereIn('city', $cities));
        }
    }
}
