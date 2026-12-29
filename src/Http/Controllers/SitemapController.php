<?php

declare(strict_types=1);

namespace Jessecruz\SimpleBlog\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Jessecruz\SimpleBlog\Models\Post;
use Jessecruz\SimpleBlog\Models\PostCategory;
use Jessecruz\SimpleBlog\Support\Locales;

/**
 * XML sitemap of the blog: the index, every category with published posts
 * and every published post. With more than one language, the index and the
 * categories are listed once for each language that has posts in them.
 */
final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $posts = Post::published()
            ->select(['id', 'slug', 'blog_category_id', 'published_at', 'updated_at', ...(Locales::enabled() ? ['locale'] : [])])
            ->latest('published_at')
            ->latest('id')
            ->get();

        // Empty categories would be thin pages, so only those with published posts.
        $categories = PostCategory::whereIn('id', $posts->pluck('blog_category_id')->unique())
            ->orderBy('name')
            ->get();

        $listings = [];

        foreach (Locales::enabled() ? Locales::all() : [null] as $locale) {
            $inLocale = $locale === null ? $posts : $posts->filter(fn (Post $post): bool => $post->effectiveLocale() === $locale);

            // The default index is always there, even before the first post.
            if ($inLocale->isEmpty() && $locale !== null && $locale !== Locales::default()) {
                continue;
            }

            $listings[] = ['url' => Locales::route('index', [], $locale), 'posts' => $inLocale];

            foreach ($categories as $category) {
                $inCategory = $inLocale->where('blog_category_id', $category->id);

                if ($inCategory->isNotEmpty()) {
                    $listings[] = ['url' => Locales::route('category', $category, $locale), 'posts' => $inCategory];
                }
            }
        }

        return response()->view('blog::sitemap', [
            'posts' => $posts,
            'categories' => $categories,
            'listings' => $listings,
        ], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
