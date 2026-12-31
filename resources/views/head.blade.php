{{--
    SEO-Angaben im <head> des Layouts:
    @include('moonshine-seo::head', ['fallbackTitle' => trim($__env->yieldContent('title'))])
    Das Model der Seite (Produkt, Seite, Kategorie) wird aus den Daten erkannt,
    die der Controller an die View übergeben hat.
--}}
@php($seo = app(\SchilinskiAlexander\MoonShineSeo\Support\SeoManager::class)->resolve(
    app(\SchilinskiAlexander\MoonShineSeo\Support\ViewDataCapture::class)->data() ?? [],
    (string) ($fallbackTitle ?? ''),
))
<title>{{ $seo->title }}</title>
@if ($seo->description)
    <meta name="description" content="{{ $seo->description }}">
@endif
<meta name="robots" content="{{ $seo->robots }}">
<link rel="canonical" href="{{ $seo->canonical }}">
<meta property="og:type" content="{{ $seo->ogType }}">
<meta property="og:site_name" content="{{ $seo->siteName }}">
<meta property="og:locale" content="{{ $seo->locale }}">
<meta property="og:title" content="{{ $seo->title }}">
<meta property="og:url" content="{{ $seo->canonical }}">
@if ($seo->description)
    <meta property="og:description" content="{{ $seo->description }}">
@endif
@if ($seo->image)
    <meta property="og:image" content="{{ $seo->image }}">
    <meta name="twitter:card" content="summary_large_image">
@else
    <meta name="twitter:card" content="summary">
@endif
@foreach ($seo->schema as $schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
