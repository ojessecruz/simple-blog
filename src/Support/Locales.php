<?php

declare(strict_types=1);

namespace Jessecruz\SimpleBlog\Support;

use Illuminate\Support\Facades\Lang;
use Jessecruz\SimpleBlog\Models\Post;
use Jessecruz\SimpleBlog\Models\PostCategory;

/**
 * The languages a blog publishes in (`config('blog.locales')`). The first one
 * is the default and keeps the plain URLs (/blog); the others get their own
 * listings (/blog/en). Fewer than two languages turns the feature off, and
 * then nothing here touches the `locale` and `translation_group` columns, so
 * hosts that haven't run that migration keep working.
 */
final class Locales
{
    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $locales = array_filter((array) config('blog.locales', []), fn (mixed $locale): bool => is_string($locale) && $locale !== '');

        return array_values(array_unique($locales));
    }

    public static function enabled(): bool
    {
        return count(self::all()) > 1;
    }

    public static function default(): string
    {
        return self::all()[0] ?? app()->getLocale();
    }

    /**
     * The app's locale when the blog publishes in it, else the default.
     */
    public static function current(): string
    {
        return self::match(app()->getLocale()) ?? self::default();
    }

    /**
     * The configured locale a value refers to, whatever its case or separator
     * ("pt-br" → "pt_BR"). Null when the blog doesn't publish in it.
     */
    public static function match(string $value): ?string
    {
        foreach (self::all() as $locale) {
            if (self::segment($locale) === self::segment($value)) {
                return $locale;
            }
        }

        return null;
    }

    /**
     * How a locale appears in URLs and route names: "pt_BR" → "pt-br".
     */
    public static function segment(string $locale): string
    {
        return strtolower(str_replace('_', '-', $locale));
    }

    /**
     * How a locale appears in HTML: "pt_BR" → "pt-BR".
     */
    public static function tag(string $locale): string
    {
        return str_replace('_', '-', $locale);
    }

    /**
     * The language's own name, or its tag when the lang files don't have it.
     */
    public static function name(string $locale): string
    {
        return self::own('language_name', $locale) ?? self::tag($locale);
    }

    /**
     * Link text to a post's version in a language, written in that language.
     */
    public static function readIn(string $locale): string
    {
        return self::own('read_in_language', $locale) ?? self::name($locale);
    }

    /**
     * URL of a listing route ("index", "category" or "feed") in a language,
     * the current one unless told otherwise.
     */
    public static function route(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        $locale ??= self::current();
        $prefix = self::enabled() && $locale !== self::default() ? 'blog.'.self::segment($locale).'.' : 'blog.';

        return route($prefix.$name, $parameters);
    }

    /**
     * URLs of the published versions of a post, by locale. Empty unless there
     * are at least two.
     *
     * @return array<string, string>
     */
    public static function postAlternates(Post $post): array
    {
        if (! self::enabled()) {
            return [];
        }

        $versions = $post->otherVersions()
            ->filter(fn (Post $version): bool => $version->isPublished())
            ->push($post)
            ->keyBy(fn (Post $version): string => $version->effectiveLocale());

        return self::ordered(fn (string $locale): ?string => $versions->get($locale)?->url());
    }

    /**
     * URLs of a listing in each language that has published posts in it, by
     * locale. Empty unless there are at least two.
     *
     * @return array<string, string>
     */
    public static function listingAlternates(?PostCategory $category = null): array
    {
        if (! self::enabled()) {
            return [];
        }

        $used = Post::published()
            ->when($category, fn ($query) => $query->where('blog_category_id', $category?->id))
            ->distinct()
            ->pluck('locale')
            ->map(fn (?string $locale): string => $locale ?? self::default())
            ->push(self::current());

        return self::ordered(fn (string $locale): ?string => match (true) {
            ! $used->contains($locale) => null,
            $category !== null => self::route('category', $category, $locale),
            default => self::route('index', [], $locale),
        });
    }

    /**
     * @param  callable(string): ?string  $url
     * @return array<string, string>
     */
    private static function ordered(callable $url): array
    {
        $urls = [];

        foreach (self::all() as $locale) {
            $found = $url($locale);

            if ($found !== null) {
                $urls[$locale] = $found;
            }
        }

        return count($urls) > 1 ? $urls : [];
    }

    /** A package string in exactly that language, without falling back to another. */
    private static function own(string $key, string $locale): ?string
    {
        $key = 'blog::messages.'.$key;

        return Lang::has($key, $locale, false) ? (string) __($key, [], $locale) : null;
    }
}
