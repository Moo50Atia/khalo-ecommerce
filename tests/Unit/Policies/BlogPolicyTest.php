<?php

namespace Tests\Unit\Policies;

use App\Models\User;
use App\Policies\BlogPolicy;
use PHPUnit\Framework\TestCase;

class BlogPolicyTest extends TestCase
{
    protected BlogPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new BlogPolicy;
    }

    public function test_view_any_returns_true_for_authorized_roles()
    {
        $admin = (new User)->forceFill(['status' => 'active']);
        $admin->role = 'admin';

        $vendor = (new User)->forceFill(['status' => 'active']);
        $vendor->role = 'vendor';

        $superAdmin = (new User)->forceFill(['status' => 'active']);
        $superAdmin->role = 'superadmin';

        $user = (new User)->forceFill(['status' => 'active']);
        $user->role = 'user';

        $this->assertTrue($this->policy->viewAny($admin));
        $this->assertFalse($this->policy->viewAny($vendor));
        $this->assertTrue($this->policy->viewAny($superAdmin));
        $this->assertFalse($this->policy->viewAny($user));
    }

    public function test_create_returns_true_for_authorized_roles()
    {
        $admin = (new User)->forceFill(['status' => 'active']);
        $admin->role = 'admin';

        $vendor = (new User)->forceFill(['status' => 'active']);
        $vendor->role = 'vendor';

        $user = (new User)->forceFill(['status' => 'active']);
        $user->role = 'user';

        $this->assertTrue($this->policy->create($admin));
        $this->assertFalse($this->policy->create($vendor));
        $this->assertFalse($this->policy->create($user));
    }

    // Note: view, update, delete use Eloquent scopes (static calls)
    // and are better suited for Feature tests with RefreshDatabase.
    // They are included in the Priority 1 (Phase 3/4) Feature tests.
}
