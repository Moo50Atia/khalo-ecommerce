<?php

namespace App\Http\Controllers\all_pages;

use App\Http\Controllers\Controller;
use App\Http\Requests\BlogRequest;
use App\Models\Blog;
use App\Models\BlogReview;
use App\Repositories\Contracts\BlogRepositoryInterface;
use App\Services\ReviewManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BlogController extends Controller
{
    protected $reviewManagementService;

    protected $blogRepository;

    public function __construct(
        ReviewManagementService $reviewManagementService,
        BlogRepositoryInterface $blogRepository
    ) {
        $this->reviewManagementService = $reviewManagementService;
        $this->blogRepository = $blogRepository;
    }

    public function index(): View
    {
        $blogs = $this->blogRepository->getForPublic(['per_page' => 10]);
        $special_blogs = $this->blogRepository->getTopRated(5);

        return view('public.blogs.index', compact('blogs', 'special_blogs'));
    }

    public function create(): View
    {
        return view('public.blogs.create');
    }

    public function store(BlogRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['author_id'] = Auth::user()->id;
        // $data['is_published'] = $request->has('is_published');
        // $data['published_at'] = $request->has('is_published') ? now() : null;
        unset($data['featured_image']); // لو بتخزنها في جدول images

        $blog = Blog::create($data);

        if ($request->hasFile('featured_image')) {
            $path = $request->file('featured_image')->store('blogs', 'public');

            // 3. أنشئ image مربوطة بالمقال
            $blog->image()->create([
                'url' => $path,
            ]);
        }

        return redirect()->route('blogs.index')->with('success', __('admin.blog_messages.created'));
    }

    public function show(Blog $blog): View
    {
        abort_unless($blog->is_published, 404);

        return view('public.blogs.show', compact('blog'));
    }

    public function edit(Blog $blog): View
    {
        return view('public.blogs.edit', compact('blog'));
    }

    public function update(BlogRequest $request, Blog $blog): RedirectResponse
    {
        $data = $request->validated();
        $data['author_id'] = Auth::user()->id;
        $data['is_published'] = $request->has('is_published');
        $data['published_at'] = $request->has('is_published') ? now() : null;
        unset($data['featured_image']); // لو بتخزنها في جدول images

        $blog->update($data);
        if ($request->hasFile('featured_image')) {
            $path = $request->file('featured_image')->store('blogs', 'public');

            // 3. أنشئ image مربوطة بالمقال
            $blog->image()->update([
                'url' => $path,
            ]);
        }

        return redirect()->route('blogs.index')->with('success', __('admin.blog_messages.updated'));
    }

    public function destroy(Blog $blog): RedirectResponse
    {
        $blog->delete();

        return redirect()->route('blogs.index')->with('success', __('admin.blog_messages.deleted'));
    }

    public function rate(Request $request, Blog $blog): RedirectResponse
    {
        abort_unless($blog->is_published, 404);
        $request->validate(['rate' => 'required|integer|between:1,5']);
        $result = $this->reviewManagementService->createOrUpdateBlogReview($request, $blog);

        return redirect()->back()->with('success', $result['message']);
    }

    public function destroyReview(BlogReview $review): RedirectResponse
    {
        $result = $this->reviewManagementService->deleteBlogReview($review);

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            abort(403, $result['message']);
        }
    }
}
