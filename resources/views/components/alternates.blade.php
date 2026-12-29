{{-- hreflang links for the <head>: the page itself and its versions in other languages --}}
@props(['urls' => []])
@foreach($urls as $locale => $url)
    <link rel="alternate" hreflang="{{ \Jessecruz\SimpleBlog\Support\Locales::tag($locale) }}" href="{{ $url }}">
@endforeach
@isset($urls[\Jessecruz\SimpleBlog\Support\Locales::default()])
    <link rel="alternate" hreflang="x-default" href="{{ $urls[\Jessecruz\SimpleBlog\Support\Locales::default()] }}">
@endisset
