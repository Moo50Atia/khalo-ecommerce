<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('index', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('inactive accounts cannot sign in', function (string $status) {
    $user = User::factory()->create(['status' => $status]);
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
})->with(['suspended', 'banned']);

test('staff sign in through the dashboard and are directed to MFA setup', function (string $role) {
    $user = User::factory()->create(['role' => $role, 'mfa_enabled' => false]);

    $this->withSession(['url.intended' => '/user/cart'])
        ->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('admin.dashboard'));

    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.mfa.setup'));
})->with(['admin', 'superadmin']);

test('customer sign in retains the intended destination', function () {
    $user = User::factory()->create(['role' => 'user']);

    $this->withSession(['url.intended' => '/user/cart'])
        ->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/user/cart');
});
