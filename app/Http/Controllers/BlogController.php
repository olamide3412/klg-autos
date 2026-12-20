<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\SeoData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;

class BlogController extends Controller
{
    // ─── Public Routes ────────────────────────────────────────────────────────

    /**
     * Public blog listing page.
     */
    public function publicIndex(Request $request)
    {
        $query = BlogPost::published()->with('author:id,name');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('excerpt', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('date')) {
            $query->whereDate('published_at', $request->date);
        }

        // Sort
        if ($request->sort === 'oldest') {
            $query->oldest('published_at');
        } else {
            $query->latest('published_at');
        }

        // ?view=list → full editorial list (from "More →" button)
        if ($request->view === 'list') {
            $layoutStyle = 'editorial_list';
            $perPage     = 12;
        } else {
            $layoutStyle = 'hero_split';   // Blog always uses hero_split as default
            $perPage     = 4;              // 1 featured + 3 side panel
        }

        $posts = $query->paginate($perPage);
        $hasPosts = BlogPost::published()->exists();
        $seo = (new SeoData(
            title: 'Blog & Automotive News',
            description: 'Read articles, car buying tips, and showroom updates from KLG Autos.',
            robots: $hasPosts ? 'index, follow' : 'noindex, follow',
            jsonLd: [
                JsonLdBuilder::webPage('CollectionPage', 'Blog & Automotive News', 'Articles and updates from KLG Autos.', JsonLdBuilder::getBaseUrl() . '/blog'),
                JsonLdBuilder::breadcrumbs(['Home' => JsonLdBuilder::getBaseUrl() . '/', 'Blog' => JsonLdBuilder::getBaseUrl() . '/blog']),
            ]
        ))->toArray();

        return Inertia::render('Blog/Index', [
            'blogBanner'  => (string) setting('seo.default_og_image', ''),
            'heroSlides'  => [],
            'posts'       => $posts,
            'filters'     => $request->only(['search', 'category', 'sort', 'date', 'view']),
            'layoutStyle' => $layoutStyle,
            'seo'         => $seo,
        ])->withViewData(['meta' => $seo]);
    }

    /**
     * Public single blog post.
     */
    public function publicShow(string $slug)
    {
        $post = BlogPost::where('slug', $slug)
            ->where('status', 'published')
            ->with('author:id,name')
            ->firstOrFail();

        $related = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->limit(3)
            ->get(['id', 'title', 'slug', 'cover_image', 'published_at', 'category']);

        $postSeo = (new SeoData(
            title: $post->title,
            description: $post->excerpt ?: Str::limit(strip_tags($post->body), 155),
            ogImage: $post->cover_image ? (str_starts_with($post->cover_image, 'http') ? $post->cover_image : url($post->cover_image)) : null,
            ogType: 'article',
            jsonLd: [
                JsonLdBuilder::breadcrumbs([
                    'Home' => url('/'),
                    'Blog' => url('/blog'),
                    $post->title => url('/blog/' . $post->slug),
                ]),
            ]
        ))->toArray();

        return Inertia::render('Blog/Show', [
            'post'    => $post,
            'related' => $related,
            'seo'     => $postSeo,
        ])->withViewData(['meta' => $postSeo]);
    }

    // ─── Admin Routes ─────────────────────────────────────────────────────────

    /**
     * Admin blog list.
     */
    public function index(Request $request)
    {
        $query = BlogPost::with('author:id,name')->latest();

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return Inertia::render('Auth/Blog/Index', [
            'posts'   => $query->paginate(15),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    /**
     * Show admin create form.
     */
    public function create()
    {
        return Inertia::render('Auth/Blog/Form', ['post' => null]);
    }

    /**
     * Store a new blog post.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'excerpt'     => 'nullable|string|max:500',
            'body'        => 'required|string',
            'cover_image' => 'nullable|string',
            'category'    => 'nullable|string|max:100',
            'read_time'   => 'nullable|integer|min:1',
            'status'      => 'required|in:draft,published',
        ]);

        $validated['user_id']      = Auth::id();
        $validated['slug']         = Str::slug($validated['title']) . '-' . time();
        $validated['published_at'] = $validated['status'] === 'published' ? now() : null;

        BlogPost::create($validated);

        return redirect()->route('admin.blog.index')->with('message', 'Blog post created successfully!');
    }

    /**
     * Show admin edit form.
     */
    public function edit(BlogPost $blog)
    {
        return Inertia::render('Auth/Blog/Form', ['post' => $blog]);
    }

    /**
     * Update an existing blog post.
     */
    public function update(Request $request, BlogPost $blog)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'excerpt'     => 'nullable|string|max:500',
            'body'        => 'required|string',
            'cover_image' => 'nullable|string',
            'category'    => 'nullable|string|max:100',
            'read_time'   => 'nullable|integer|min:1',
            'status'      => 'required|in:draft,published',
        ]);

        if ($validated['status'] === 'published' && !$blog->published_at) {
            $validated['published_at'] = now();
        }

        $blog->update($validated);

        return redirect()->route('admin.blog.index')->with('message', 'Blog post updated successfully!');
    }

    /**
     * Delete a blog post.
     */
    public function destroy(BlogPost $blog)
    {
        $blog->delete();
        return redirect()->route('admin.blog.index')->with('message', 'Blog post deleted.');
    }
}
