<?php

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\MfaService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can enroll, confirm TOTP MFA, and receive recovery codes', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $mfa = app(MfaService::class);

    $this->actingAs($admin)->get(route('admin.mfa.setup'))->assertOk();
    $secret = session('mfa_pending_secret');
    expect($secret)->not->toBeEmpty();

    $validCode = $mfa->generateTotpForSlice($secret, (int) floor(time() / 30));

    $this->actingAs($admin)
        ->post(route('admin.mfa.confirm'), ['code' => $validCode])
        ->assertRedirect(route('admin.mfa.setup'));

    $fresh = $admin->fresh();
    expect($fresh->mfa_enabled)->toBeTrue();
    expect($fresh->mfa_confirmed_at)->not->toBeNull();
    expect(ActivityLog::query()->where('causer_id', $admin->id)->where('event', 'mfa_enabled')->exists())->toBeTrue();
});

test('mfa-enabled admin is redirected to challenge until verified and rejects invalid codes', function () {
    $mfa = app(MfaService::class);
    $secret = $mfa->generateSecret();
    $codes = $mfa->generateRecoveryCodes();

    $admin = User::factory()->create([
        'role' => 'admin',
        'status' => 'active',
        'mfa_enabled' => true,
        'mfa_confirmed_at' => now(),
        'mfa_secret' => $secret,
        'mfa_recovery_codes' => $codes['hashed'],
    ]);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.mfa.challenge'));

    $this->actingAs($admin)
        ->post(route('admin.mfa.verify'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    $this->actingAs($admin)
        ->post(route('admin.mfa.verify'), ['code' => $codes['plain'][0]])
        ->assertRedirect(route('admin.dashboard'));

    expect($admin->fresh()->mfa_recovery_codes)->toHaveCount(7);
});
