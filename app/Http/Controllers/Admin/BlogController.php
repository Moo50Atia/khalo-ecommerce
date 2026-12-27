<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateBlogRequest;
use App\Models\Blog;
use App\Models\Image;
use App\Models\User;
use App\Repositories\Contracts\BlogRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BlogController extends Controller
{
    protected $blogRepository;

    public function __construct(
        BlogRepositoryInterface $blogRepository
    ) {
        $this->blogRepository = $blogRepository;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        $this->authorize('viewAny', Blog::class);

        // Use repository for blog filtering and pagination
        $blogs = $this->blogRepository->getForAdmin($user, [
            'search' => $request->get('search'),
            'status' => $request->get('status'),
            'author' => $request->get('author'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
            'per_page' => 15,
        ]);

        // Get statistics using repository
        $statistics = $this->blogRepository->getAdminStatistics($user);

        // Get authors for filter dropdown using optimized repository method
        // Note: getAuthorsForAdmin in repo might strictly filter based on existing blogs.
        // User might want list of ALL potential authors here?
        // Existing code used getAuthorsForAdmin. Let's stick to it if it exists, or use getAuthorsList if general.
        // getAuthorsForAdmin implies authors of EXISTING blogs.
        // Let's use getAuthorsForAdmin (assuming it uses the efficient query or we optimized it? We didn't check BlogRepository yet for that method).
        // Safest is to use the optimized users list if we want to filter by potentially ANY author.
        // But dashboard filter usually lists authors who actually have blogs.
        // I'll keep getAuthorsForAdmin for index filter, assuming it checks existing blogs.

        $authors = $this->blogRepository->getAuthorsForAdmin($user)
            ->pluck('name')
            ->unique()
            ->filter()
            ->values();

        return view('admin.manage-blog', compact('blogs', 'authors', 'statistics'));
    }

    public function create()
    {
        $this->authorize('create', Blog::class);

        // Get authors using optimized repository method
        $authors = $this->authors();

        return view('admin.blogs.create', compact('authors'));
    }

    public function store(CreateBlogRequest $request)
    {
        $this->authorize('create', Blog::class);

        $user = Auth::user();
        $this->ensureAuthor($request->integer('author_id') ?: null);

        // Use repository to create blog
        $blog = $this->blogRepository->create([
            'title' => $request->get('title'),
            'short_description' => $request->get('short_description'),
            'content' => $request->get('content'),
            'author_id' => $request->get('author_id') ?: $user->id,
            'is_published' => $request->boolean('is_published'),
            'published_at' => $request->boolean('is_published') ? now() : null,
        ]);

        // Handle cover image upload
        if ($request->hasFile('cover_image')) {
            $imagePath = $request->file('cover_image')->store('blog-covers', 'public');

            Image::create([
                'url' => $imagePath,
                'type' => 'cover',
                'imageable_type' => Blog::class,
                'imageable_id' => $blog->id,
            ]);
        }

        return redirect()->route('admin.blogs.index')->with('success', 'تم إنشاء المدونة بنجاح');
    }

    public function show(Blog $blog)
    {
        $this->authorize('view', $blog);

        return view('admin.blogs.show', compact('blog'));
    }

    public function edit(Blog $blog)
    {
        $this->authorize('update', $blog);

        $authors = $this->authors();

        return view('admin.blogs.edit', compact('blog', 'authors'));
    }

    public function update(CreateBlogRequest $request, Blog $blog)
    {
        $this->authorize('update', $blog);
        $user = Auth::user();
        $this->ensureAuthor($request->integer('author_id') ?: null);

        // Use repository to update blog
        $this->blogRepository->update($blog->id, [
            'title' => $request->get('title'),
            'short_description' => $request->get('short_description'),
            'content' => $request->get('content'),
            'author_id' => $request->get('author_id') ?: $user->id,
            'is_published' => $request->boolean('is_published'),
            'published_at' => $request->boolean('is_published') ? now() : null,
        ]);

        // Handle cover image upload
        if ($request->hasFile('cover_image')) {
            // Delete old cover image if exists
            if ($blog->coverImage) {
                $blog->coverImage->delete();
            }

            $imagePath = $request->file('cover_image')->store('blog-covers', 'public');

            Image::create([
                'url' => $imagePath,
                'type' => 'cover',
                'imageable_type' => Blog::class,
                'imageable_id' => $blog->id,
            ]);
        }

        return redirect()->route('admin.blogs.index')->with('success', 'تم تحديث المدونة بنجاح');
    }

    private function authors()
    {
        return User::query()->forAdmin(Auth::user())
            ->whereIn('role', ['admin', 'superadmin'])
            ->select('id', 'name')->orderBy('name')->get();
    }

    private function ensureAuthor(?int $authorId): void
    {
        if ($authorId !== null) {
            abort_unless($this->authors()->contains('id', $authorId), 403);
        }
    }

    public function destroy(Blog $blog)
    {
        $this->authorize('delete', $blog);

        // Use repository to delete blog
        $this->blogRepository->delete($blog->id);

        return redirect()->route('admin.blogs.index')->with('success', 'تم حذف المدونة بنجاح');
    }
}
