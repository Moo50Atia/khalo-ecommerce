<?php

namespace Tests\Unit\Policies;

use App\Models\Subscription;
use App\Models\User;
use App\Policies\SubscriptionPolicy;
use PHPUnit\Framework\TestCase;

class SubscriptionPolicyTest extends TestCase
{
    protected SubscriptionPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new SubscriptionPolicy;
    }

    public function test_view_any_returns_true_for_admin()
    {
        $admin = new User;
        $admin->role = 'admin';

        $user = new User;
        $user->role = 'user';

        $this->assertTrue($this->policy->viewAny($admin));
        $this->assertFalse($this->policy->viewAny($user));
    }

    public function test_view_returns_true_for_admin_or_owner()
    {
        $admin = new User;
        $admin->role = 'admin';

        $owner = new User;
        $owner->role = 'user';
        $owner->id = 1;

        $other = new User;
        $other->role = 'user';
        $other->id = 2;

        $subscription = new Subscription;
        $subscription->user_id = 1;

        $this->assertTrue($this->policy->view($admin, $subscription));
        $this->assertTrue($this->policy->view($owner, $subscription));
        $this->assertFalse($this->policy->view($other, $subscription));
    }

    public function test_create_returns_true_for_everyone()
    {
        $user = new User;
        $this->assertTrue($this->policy->create($user));
    }

    public function test_update_returns_true_only_for_admin()
    {
        $admin = new User;
        $admin->role = 'admin';

        $user = new User;
        $user->role = 'user';

        $subscription = new Subscription;

        $this->assertTrue($this->policy->update($admin, $subscription));
        $this->assertFalse($this->policy->update($user, $subscription));
    }

    public function test_delete_returns_true_only_for_admin()
    {
        $admin = new User;
        $admin->role = 'admin';

        $user = new User;
        $user->role = 'user';

        $subscription = new Subscription;

        $this->assertTrue($this->policy->delete($admin, $subscription));
        $this->assertFalse($this->policy->delete($user, $subscription));
    }
}
