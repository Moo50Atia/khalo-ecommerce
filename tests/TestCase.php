<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsVerifiedStaff(User $user): static
    {
        $user->forceFill(['mfa_enabled' => true])->saveQuietly();

        return $this->withSession(['mfa_verified_for_user_id' => $user->id])->actingAs($user);
    }
}
