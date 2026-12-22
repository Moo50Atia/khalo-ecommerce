<?php

namespace Tests\Unit\Policies;

use App\Models\Order;
use App\Models\User;
use App\Models\Vendor;
use App\Policies\OrderPolicy;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Mockery;
use PHPUnit\Framework\TestCase;

class OrderPolicyTest extends TestCase
{
    protected OrderPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new OrderPolicy;
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_view_any_returns_true(): void
    {
        $this->assertTrue($this->policy->viewAny(new User));
    }

    public function test_view_returns_true_for_admin(): void
    {
        $this->assertTrue($this->policy->view(new User(['role' => 'admin']), new Order));
    }

    public function test_view_returns_true_for_order_owner(): void
    {
        $user = (new User)->forceFill(['role' => 'user', 'id' => 1]);
        $order = (new Order)->forceFill(['user_id' => 1]);
        $this->assertTrue($this->policy->view($user, $order));
    }

    public function test_view_returns_false_for_another_user(): void
    {
        $user = (new User)->forceFill(['role' => 'user', 'id' => 1]);
        $order = (new Order)->forceFill(['user_id' => 2]);
        $this->assertFalse($this->policy->view($user, $order));
    }

    public function test_view_returns_true_for_vendor_if_owns_product(): void
    {
        $vendor = new Vendor;
        $vendor->id = 10;
        $user = new User(['role' => 'vendor']);
        $user->setRelation('vendor', $vendor);

        $order = Mockery::mock(Order::class);
        $itemsRelation = Mockery::mock(HasMany::class);
        $order->shouldReceive('items')->andReturn($itemsRelation);
        $itemsRelation->shouldReceive('where')->with('vendor_id', 10)->andReturnSelf();
        $itemsRelation->shouldReceive('exists')->andReturn(true);

        $this->assertTrue($this->policy->view($user, $order));
    }

    public function test_update_returns_true_for_admin(): void
    {
        $this->assertTrue($this->policy->update((new User)->forceFill(['role' => 'admin']), new Order));
    }

    public function test_customer_can_update_only_own_pending_order(): void
    {
        $customer = (new User)->forceFill(['role' => 'user', 'id' => 1]);
        $this->assertTrue($this->policy->update($customer, (new Order)->forceFill(['user_id' => 1, 'status' => 'pending'])));
        $this->assertFalse($this->policy->update($customer, (new Order)->forceFill(['user_id' => 1, 'status' => 'processing'])));
        $this->assertFalse($this->policy->update($customer, (new Order)->forceFill(['user_id' => 2, 'status' => 'pending'])));
    }

    public function test_delete_returns_true_only_for_admin(): void
    {
        $this->assertTrue($this->policy->delete((new User)->forceFill(['role' => 'admin']), new Order));
        $this->assertFalse($this->policy->delete((new User)->forceFill(['role' => 'user']), new Order));
    }
}
