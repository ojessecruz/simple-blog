@extends(config('blog.layouts.public'))

@php
    $seoTitle = isset($currentCategory)
        ? \Jessecruz\SimpleBlog\Support\Seo::categoryTitle($currentCategory)
        : \Jessecruz\SimpleBlog\Support\Seo::indexTitle();
    $seoDescription = \Jessecruz\SimpleBlog\Support\Seo::indexDescription($currentCategory ?? null);
    $seoImage = \Jessecruz\SimpleBlog\Support\Seo::defaultImage();
@endphp

@push('head')
    <title>{{ $seoTitle }}</title>
    @if(\Illuminate\Support\Facades\Route::has('blog.feed'))
        <link rel="alternate" type="application/rss+xml" title="{{ \Jessecruz\SimpleBlog\Support\Seo::blogName() }}" href="{{ \Jessecruz\SimpleBlog\Support\Locales::route('feed') }}">
    @endif
    @if($seoDescription)
        <meta name="description" content="{{ $seoDescription }}">
        <meta property="og:description" content="{{ $seoDescription }}">
    @endif
    <x-blog::alternates :urls="$alternates" />
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:type" content="website">
    @if($seoImage)
        <meta property="og:image" content="{{ $seoImage }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $seoImage }}">
    @endif
@endpush

@section('content')
    <header class="relative overflow-hidden border-b border-zinc-200 dark:border-zinc-800">
        <div class="pointer-events-none absolute inset-0 text-zinc-900 dark:text-zinc-100"
             style="opacity: 0.05; background-image: radial-gradient(currentColor 1px, transparent 1px); background-size: 26px 26px;"
             aria-hidden="true"></div>

        @if(config('blog.public_back_url'))
            <div class="relative px-6 pt-6">
                <a href="{{ config('blog.public_back_url') }}"
                   class="group inline-flex items-center gap-1.5 font-mono text-xs font-semibold tracking-wide text-zinc-500 transition-colors hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-200">
                    <x-blog::icon.arrow-left class="h-4 w-4 transition-transform group-hover:-translate-x-0.5" />
                    {{ __('blog::messages.back_to_site') }}
                </a>
            </div>
        @endif

        <div class="relative mx-auto max-w-6xl px-6 pb-12 pt-8 sm:pb-14 sm:pt-10">
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.25em] text-emerald-600 dark:text-emerald-400">
                <span aria-hidden="true">✦</span>
                {{ isset($currentCategory) ? __('blog::messages.category') : __('blog::messages.latest_posts') }}
            </p>

            <h1 class="mt-4 text-5xl font-bold leading-[1.05] tracking-tight text-zinc-900 sm:text-6xl dark:text-zinc-100">
                <span class="relative inline-block font-serif italic">
                    {{ isset($currentCategory) ? $currentCategory->name : __('blog::messages.blog') }}
                    <x-blog::squiggle class="absolute -bottom-2 left-0 h-3 w-full text-emerald-500" />
                </span>
            </h1>

            {{-- Same text as the meta description: the category's, then seo.description --}}
            @if($seoDescription)
                <p class="mt-7 max-w-2xl text-base leading-relaxed text-zinc-700 sm:text-lg dark:text-zinc-300">
                    {{ $seoDescription }}
                </p>
            @endif

            <x-blog::languages :urls="$alternates" class="mt-6" />
        </div>
    </header>

    <div class="mx-auto max-w-6xl px-6 py-10">

        @if($categories->isNotEmpty())
            <nav class="mb-10 flex flex-wrap gap-2">
                <a href="{{ \Jessecruz\SimpleBlog\Support\Locales::route('index') }}"
                   @class([
                       'rounded-lg border-2 px-3 py-1 font-mono text-xs font-semibold transition-colors',
                       'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-emerald-950' => ! isset($currentCategory),
                       'border-zinc-200 text-zinc-600 hover:border-zinc-400 hover:text-zinc-900 dark:border-zinc-700 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-200' => isset($currentCategory),
                   ])>
                    {{ __('blog::messages.all') }}
                </a>
                @foreach($categories as $category)
                    @php $isCurrent = isset($currentCategory) && $currentCategory->is($category); @endphp
                    <a href="{{ \Jessecruz\SimpleBlog\Support\Locales::route('category', $category) }}"
                       @class([
                           'rounded-lg border-2 px-3 py-1 font-mono text-xs font-semibold transition-colors',
                           'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-emerald-950' => $isCurrent,
                           'border-zinc-200 text-zinc-600 hover:border-zinc-400 hover:text-zinc-900 dark:border-zinc-700 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-200' => ! $isCurrent,
                       ])>
                        {{ $category->name }}
                    </a>
                @endforeach
            </nav>
        @endif

        @if($posts->isEmpty())
            <div class="py-12 text-center">
                <p class="font-mono text-sm text-zinc-400 dark:text-zinc-500">
                    {{ __('blog::messages.no_posts_yet') }}
                </p>
            </div>
        @else
            <ul class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                @foreach($posts as $post)
                    <li class="flex">
                        <a href="{{ $post->url() }}"
                           class="group flex w-full flex-col overflow-hidden rounded-2xl border-2 border-zinc-200 bg-white transition hover:-translate-y-0.5 hover:border-zinc-300 hover:shadow-[4px_4px_0_0_theme(colors.zinc.200)] dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-700 dark:hover:shadow-[4px_4px_0_0_theme(colors.zinc.800)]">
                            <div class="shrink-0 overflow-hidden border-b-2 border-zinc-200 dark:border-zinc-800">
                                @if($post->cover_image)
                                    <img src="{{ $post->cover_image }}" alt="{{ $post->title }}"
                                         loading="lazy"
                                         class="aspect-[16/10] w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                                @else
                                    <div data-cover-placeholder aria-hidden="true"
                                         class="aspect-[16/10] w-full bg-zinc-100 dark:bg-zinc-800"></div>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <span class="font-mono text-[11px] font-bold uppercase tracking-[0.2em] text-emerald-600 dark:text-emerald-400">
                                    {{ $post->category->name }}
                                </span>
                                <h2 class="mt-1.5 mb-1.5 text-lg font-bold leading-snug tracking-tight text-zinc-900 underline-offset-4 transition group-hover:underline group-hover:decoration-emerald-500 group-hover:decoration-[3px] sm:text-xl dark:text-zinc-100">
                                    {{ $post->title }}
                                </h2>
                                <p class="mb-4 line-clamp-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                    {{ $post->excerpt }}
                                </p>
                                <div class="mt-auto flex flex-wrap items-center gap-2 font-mono text-xs text-zinc-700 dark:text-zinc-200">
                                    @if ($post->authorAvatarUrl())
                                        <img src="{{ $post->authorAvatarUrl() }}" alt="" class="size-[24px] shrink-0 rounded-full border border-zinc-300 object-cover dark:border-zinc-600" />
                                    @else
                                        <span aria-hidden="true" class="flex size-[24px] shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[9px] font-bold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400">{{ $post->authorInitials() }}</span>
                                    @endif
                                    <span>{{ $post->authorName() }}</span>
                                    <span aria-hidden="true" class="text-emerald-500">✦</span>
                                    <time datetime="{{ $post->published_at->toIso8601String() }}">
                                        {{ \Jessecruz\SimpleBlog\Support\Dates::format($post->published_at, __('blog::messages.date_format')) }}
                                    </time>
                                    <span aria-hidden="true" class="text-emerald-500">✦</span>
                                    <span>{{ $post->reading_time }} {{ __('blog::messages.min_read') }}</span>
                                </div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if($posts->hasPages())
                <nav aria-label="{{ __('blog::messages.pagination') }}" class="mt-12 flex items-center justify-between gap-4 font-mono text-xs font-semibold">
                    @if($posts->previousPageUrl())
                        <a href="{{ $posts->previousPageUrl() }}" rel="prev"
                           class="group inline-flex items-center gap-1.5 rounded-lg border-2 border-zinc-200 px-3 py-2 text-zinc-600 transition-colors hover:border-zinc-400 hover:text-zinc-900 dark:border-zinc-700 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-200">
                            <x-blog::icon.arrow-left class="h-4 w-4 transition-transform group-hover:-translate-x-0.5" />
                            {{ __('blog::messages.newer_posts') }}
                        </a>
                    @else
                        <span></span>
                    @endif

                    <span class="hidden text-zinc-500 sm:inline dark:text-zinc-400">
                        {{ __('blog::messages.page_of', ['page' => $posts->currentPage(), 'total' => $posts->lastPage()]) }}
                    </span>

                    @if($posts->nextPageUrl())
                        <a href="{{ $posts->nextPageUrl() }}" rel="next"
                           class="group inline-flex items-center gap-1.5 rounded-lg border-2 border-zinc-200 px-3 py-2 text-zinc-600 transition-colors hover:border-zinc-400 hover:text-zinc-900 dark:border-zinc-700 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-200">
                            {{ __('blog::messages.older_posts') }}
                            <x-blog::icon.arrow-right class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                        </a>
                    @else
                        <span></span>
                    @endif
                </nav>
            @endif
        @endif

        @if(config('blog.cta_view'))
            <div class="mt-12">
                @includeIf(config('blog.cta_view'))
            </div>
        @endif
    </div>
@endsection
