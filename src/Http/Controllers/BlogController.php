<?php

declare(strict_types=1);

namespace Jessecruz\SimpleBlog\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Jessecruz\SimpleBlog\Models\Post;
use Jessecruz\SimpleBlog\Models\PostCategory;
use Jessecruz\SimpleBlog\Support\Locales;
use Jessecruz\SimpleBlog\Support\ViewCounter;

final class BlogController extends Controller
{
    public function index(): View
    {
        $posts = $this->paginate(Post::published()->inLocale());

        $categories = PostCategory::orderBy('name')->get();

        $alternates = $this->listingAlternates($posts);

        return view('blog::index', compact('posts', 'categories', 'alternates'));
    }

    public function show(Post $post, Request $request): View
    {
        if (! $post->isPublished()) {
            abort(404);
        }

        ViewCounter::record($post, $request);
        $this->usePostLocale($post);

        $relatedPosts = Post::published()
            ->inLocale()
            ->where('id', '!=', $post->id)
            ->where('blog_category_id', $post->blog_category_id)
            ->with('category')
            ->latest('published_at')
            ->limit(3)
            ->get();

        $post->load('category', 'author');
        $alternates = Locales::postAlternates($post);

        return view('blog::show', compact('post', 'relatedPosts', 'alternates'));
    }

    public function category(PostCategory $category): View
    {
        $posts = $this->paginate(Post::published()->inLocale()->where('blog_category_id', $category->id));

        $categories = PostCategory::orderBy('name')->get();
        $currentCategory = $category;
        $alternates = $this->listingAlternates($posts, $category);

        return view('blog::index', compact('posts', 'categories', 'currentCategory', 'alternates'));
    }

    public function preview(Post $post): Response
    {
        $this->usePostLocale($post);

        $relatedPosts = Post::query()
            ->inLocale()
            ->where('id', '!=', $post->id)
            ->where('blog_category_id', $post->blog_category_id)
            ->with('category')
            ->latest('published_at')
            ->limit(3)
            ->get();

        $post->load('category', 'author');
        $alternates = Locales::postAlternates($post);

        // Header rather than a meta tag alone, so it holds with any host layout.
        return response()
            ->view('blog::show', compact('post', 'relatedPosts', 'alternates'))
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** The page around a post is in the post's language. */
    private function usePostLocale(Post $post): void
    {
        if (Locales::enabled()) {
            app()->setLocale($post->effectiveLocale());
        }
    }

    /**
     * Only for the first page: page 2 in one language isn't page 2 in another.
     *
     * @param  LengthAwarePaginator<int, Post>  $posts
     * @return array<string, string>
     */
    private function listingAlternates(LengthAwarePaginator $posts, ?PostCategory $category = null): array
    {
        return $posts->currentPage() === 1 ? Locales::listingAlternates($category) : [];
    }

    /**
     * @param  Builder<Post>  $query
     * @return LengthAwarePaginator<int, Post>
     */
    private function paginate(Builder $query): LengthAwarePaginator
    {
        $posts = $query
            ->with('category', 'author')
            ->latest('published_at')
            ->latest('id')
            ->paginate(max(1, (int) config('blog.per_page', 12)));

        // Pages past the end would render an empty listing search engines can index.
        abort_if($posts->isEmpty() && $posts->currentPage() > 1, 404);

        return $posts;
    }
}
