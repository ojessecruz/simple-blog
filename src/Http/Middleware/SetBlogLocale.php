<?php

declare(strict_types=1);

namespace Jessecruz\SimpleBlog\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetBlogLocale
{
    /**
     * @param  string|null  $locale  Language of the route, on blogs published in more than one
     */
    public function handle(Request $request, Closure $next, ?string $locale = null): Response
    {
        $locale ??= config('blog.locale');

        if (is_string($locale) && $locale !== '') {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
