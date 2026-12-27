<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_list_users()
    {
        $user = User::factory()->create(['name' => 'Regular User']);

        $response = $this->actingAsVerifiedStaff($this->admin)->get(route('admin.users.index'));

        $response->assertStatus(200);
        $response->assertSee('Regular User');
    }

    public function test_admin_can_create_user()
    {
        $response = $this->actingAsVerifiedStaff($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'password' => 'password123',
                'role' => 'user',
                'status' => 'active',
            ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
    }

    public function test_uploaded_avatar_is_saved_for_admin_lists_and_user_details(): void
    {
        Storage::fake('public');
        $avatar = UploadedFile::fake()->image('profile.png');

        $response = $this->actingAsVerifiedStaff($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Avatar Account',
                'email' => 'avatar-account@example.test',
                'password' => 'password123',
                'role' => 'user',
                'status' => 'active',
                'avatar' => $avatar,
            ]);

        $response->assertRedirect(route('admin.users.index'));
        $user = User::query()->where('email', 'avatar-account@example.test')->firstOrFail();
        $imagePath = $user->images()->where('type', 'avatar')->firstOrFail()->url;
        Storage::disk('public')->assertExists($imagePath);

        $this->actingAsVerifiedStaff($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('storage/'.$imagePath);
        $this->actingAsVerifiedStaff($this->admin)
            ->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('storage/'.$imagePath);
        $this->actingAsVerifiedStaff($this->admin)
            ->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee('storage/'.$imagePath);
    }

    public function test_updating_avatar_replaces_the_saved_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Storage::disk('public')->put('avatars/previous.png', 'previous');
        $previous = $user->images()->create([
            'url' => 'avatars/previous.png',
            'type' => 'avatar',
        ]);

        $this->actingAsVerifiedStaff($this->admin)
            ->put(route('admin.users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'password' => '',
                'role' => 'user',
                'status' => 'active',
                'avatar' => UploadedFile::fake()->image('updated-profile.png'),
            ])
            ->assertRedirect(route('admin.users.index'));

        $current = $user->images()->where('type', 'avatar')->firstOrFail();
        $this->assertNotSame($previous->url, $current->url);
        Storage::disk('public')->assertMissing($previous->url);
        Storage::disk('public')->assertExists($current->url);
        $this->actingAsVerifiedStaff($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('storage/'.$current->url);
    }

    public function test_admin_can_update_user_without_password()
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'password' => Hash::make('old_password'),
        ]);

        $response = $this->actingAsVerifiedStaff($this->admin)
            ->put(route('admin.users.update', $user->id), [
                'name' => 'New Name',
                'email' => $user->email,
                'role' => 'user',
                'status' => 'active',
                'password' => '', // Empty password
            ]);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name']);
        $user->refresh();
        $this->assertTrue(Hash::check('old_password', $user->password));
    }

    public function test_check_email_json_endpoint()
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->actingAsVerifiedStaff($this->admin)->post(route('admin.check.email'), ['email' => 'taken@example.com']);

        $response->assertJson(['exists' => true]);

        $response = $this->actingAsVerifiedStaff($this->admin)->post(route('admin.check.email'), ['email' => 'free@example.com']);
        $response->assertJson(['exists' => false]);
    }
}
