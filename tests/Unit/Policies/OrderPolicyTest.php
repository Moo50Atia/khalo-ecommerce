<?php

namespace Tests\Unit\Policies;

use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected OrderPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new OrderPolicy;
    }

    public function test_view_any_returns_true(): void
    {
        $this->assertTrue($this->policy->viewAny((new User)->forceFill(['role' => 'user', 'status' => 'active'])));
    }

    public function test_view_returns_true_for_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::factory()->create();
        $this->assertTrue($this->policy->view($admin, $order));
    }

    public function test_view_returns_true_for_order_owner(): void
    {
        $user = (new User)->forceFill(['role' => 'user', 'status' => 'active', 'id' => 1]);
        $order = (new Order)->forceFill(['user_id' => 1]);
        $this->assertTrue($this->policy->view($user, $order));
    }

    public function test_view_returns_false_for_another_user(): void
    {
        $user = (new User)->forceFill(['role' => 'user', 'status' => 'active', 'id' => 1]);
        $order = (new Order)->forceFill(['user_id' => 2]);
        $this->assertFalse($this->policy->view($user, $order));
    }

    public function test_view_returns_false_for_vendor_role_in_single_brand_mvp(): void
    {
        $user = (new User)->forceFill(['role' => 'vendor', 'id' => 99]);
        $order = (new Order)->forceFill(['user_id' => 1]);

        $this->assertFalse($this->policy->view($user, $order));
    }

    public function test_update_denies_direct_admin_mutation(): void
    {
        $this->assertFalse($this->policy->update((new User)->forceFill(['role' => 'admin', 'status' => 'active']), new Order));
    }

    public function test_customer_can_update_only_own_pending_order(): void
    {
        $customer = (new User)->forceFill(['role' => 'user', 'status' => 'active', 'id' => 1]);
        $this->assertTrue($this->policy->update($customer, (new Order)->forceFill(['user_id' => 1, 'status' => 'pending'])));
        $this->assertFalse($this->policy->update($customer, (new Order)->forceFill(['user_id' => 1, 'status' => 'processing'])));
        $this->assertFalse($this->policy->update($customer, (new Order)->forceFill(['user_id' => 2, 'status' => 'pending'])));
    }

    public function test_delete_is_denied_for_all_roles(): void
    {
        $this->assertFalse($this->policy->delete((new User)->forceFill(['role' => 'admin']), new Order));
        $this->assertFalse($this->policy->delete((new User)->forceFill(['role' => 'superadmin']), new Order));
        $this->assertFalse($this->policy->delete((new User)->forceFill(['role' => 'user']), new Order));
    }
}
