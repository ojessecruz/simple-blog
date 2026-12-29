{{-- Links to the same page in the blog's other languages. `post`: phrase them as "Read in English" --}}
@props(['urls' => [], 'post' => false])
@php
    $locales = \Jessecruz\SimpleBlog\Support\Locales::class;
    $others = array_diff_key($urls, [$locales::current() => true]);
@endphp
@if($others !== [])
    <div {{ $attributes->class('flex flex-wrap gap-x-4 gap-y-1 font-mono text-xs font-semibold') }} data-blog-languages>
        @foreach($others as $locale => $url)
            <a href="{{ $url }}" hreflang="{{ $locales::tag($locale) }}" lang="{{ $locales::tag($locale) }}"
               class="text-zinc-600 underline decoration-emerald-500 underline-offset-4 transition hover:text-zinc-900 hover:decoration-2 dark:text-zinc-400 dark:hover:text-zinc-200">{{ $post ? $locales::readIn($locale) : $locales::name($locale) }}</a>
        @endforeach
    </div>
@endif
