<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    expect(auth()->user()->role)->toBe('user');
    $response->assertRedirect(route('index', absolute: false));
});

test('public registration cannot assign a privileged role', function (string $role) {
    $this->post('/register', [
        'name' => 'Shopper',
        'email' => 'shopper@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => $role,
    ])->assertSessionHasErrors('role');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'shopper@example.com']);
})->with(['vendor', 'admin', 'superadmin']);

test('the store exposes customer and admin routes without marketplace endpoints', function () {
    $names = collect(app('router')->getRoutes()->getRoutesByName())->keys();
    expect($names)->toContain('products.index', 'admin.products.index', 'user.cart', 'user.checkout.store');
    expect($names->filter(fn ($name) => str($name)->startsWith([
        'vendor.', 'profile.updateVendor', 'admin.vendors.', 'admin.plans.',
        'admin.subscriptions.', 'user.subscription.',
    ])))->toBeEmpty();
});
