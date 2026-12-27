<?php

namespace Tests\Feature\Admin;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_create_blog_with_featured_image()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->createWithContent('blog.jpg', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/8ioAAAAASUVORK5CYII='));

        $response = $this->actingAsVerifiedStaff($this->admin)
            ->post(route('admin.blogs.store'), [
                'title' => 'Admin Blog Post',
                'short_description' => 'Detailed description of the blog post',
                'content' => 'Blog post content',
                'is_published' => true,
                'cover_image' => $file,
            ]);

        $response->assertRedirect(route('admin.blogs.index'));
        $this->assertDatabaseHas('blogs', ['title' => 'Admin Blog Post']);

        $blog = Blog::where('title', 'Admin Blog Post')->first();
        $this->assertNotNull($blog->coverImage);
        Storage::disk('public')->assertExists($blog->coverImage->url);
    }

    public function test_admin_can_update_blog()
    {
        $blog = Blog::factory()->create(['author_id' => $this->admin->id]);

        $response = $this->actingAsVerifiedStaff($this->admin)
            ->put(route('admin.blogs.update', $blog->id), [
                'title' => 'Updated Blog Title',
                'short_description' => 'Updated summary',
                'content' => 'Updated content',
            ]);

        $this->assertDatabaseHas('blogs', [
            'id' => $blog->id,
            'title' => 'Updated Blog Title',
        ]);
    }

    public function test_admin_can_delete_blog()
    {
        $blog = Blog::factory()->create(['author_id' => $this->admin->id]);

        $this->actingAsVerifiedStaff($this->admin)->delete(route('admin.blogs.destroy', $blog->id));

        $this->assertDatabaseMissing('blogs', ['id' => $blog->id]);
    }
}
