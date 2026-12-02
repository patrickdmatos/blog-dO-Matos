@props([
    'title' => null,
    'description' => null,
    'type' => 'website',
    'image' => null,
    'published' => null,
])
@php
    $siteUrl = rtrim($blog['url'], '/');
    $path = '/'.ltrim(request()->path(), '/');
    $canonical = $siteUrl.($path === '/' ? '/' : $path);
    $pageTitle = $title ? $title.' · '.$blog['name'] : $blog['name'];
    $metaDescription = $description ?: $blog['description'];
    $imageUrl = $image ? (str_starts_with($image, 'http') ? $image : $siteUrl.'/'.ltrim($image, '/')) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ $blog['locale'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonical }}">
    <link rel="alternate" type="application/atom+xml" title="{{ $blog['name'] }}" href="{{ route('feed', absolute: false) }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    {{-- ?v=hash: permite cache "immutable" na Cloudflare sem servir CSS velho --}}
    <link rel="stylesheet" href="/css/app.css?v={{ substr(md5_file(public_path('css/app.css')), 0, 10) }}">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#0f2942" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0a1d30" media="(prefers-color-scheme: dark)">

    <meta property="og:site_name" content="{{ $blog['name'] }}">
    <meta property="og:locale" content="{{ str_replace('-', '_', $blog['locale']) }}">
    <meta property="og:type" content="{{ $type }}">
    <meta property="og:title" content="{{ $title ?? $blog['name'] }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if ($imageUrl)
        <meta property="og:image" content="{{ $imageUrl }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    @if ($published)
        <meta property="article:published_time" content="{{ $published->toIso8601String() }}">
    @endif
    {{ $head ?? '' }}
</head>
<body>
    <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

    <header class="site-header">
        <div class="masthead">
            <div class="container masthead__inner">
                <a class="site-title" href="{{ route('home', absolute: false) }}" @if ($path === '/') aria-current="page" @endif>
                    {{ $blog['name'] }}
                </a>
                <p class="site-tagline">{{ $blog['description'] }}</p>
            </div>
        </div>

        <nav class="topnav" aria-label="Principal">
            <div class="container">
                <ul class="menu">
                    @foreach ($blog['menu'] as $item)
                        @php
                            $href = isset($item['route']) ? route($item['route'], absolute: false) : $item['url'];
                            $active = $href === '/' ? $path === '/' : str_starts_with($path, $href);
                        @endphp
                        <li><a href="{{ $href }}" @if ($active) aria-current="page" @endif>{{ $item['label'] }}</a></li>
                    @endforeach
                    <li class="menu__rss"><a href="{{ route('feed', absolute: false) }}">RSS</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <div class="layout container">
        <main id="conteudo" class="site-main" tabindex="-1">
            {{ $slot }}
        </main>

        <aside class="sidebar" aria-label="Informações do blog">
            <section class="widget widget--nav" aria-label="Navegação">
                <details class="widget__details" open>
                    <summary class="widget__title">Navegação</summary>
                    <ul class="widget__links">
                        @foreach ($blog['menu'] as $item)
                            @php($href = isset($item['route']) ? route($item['route'], absolute: false) : $item['url'])
                            <li><a href="{{ $href }}">{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </details>
            </section>

            <section class="widget widget--feed" aria-label="Assine">
                <details class="widget__details" open>
                    <summary class="widget__title">Assine</summary>
                    <div class="widget__body">
                        <p>Acompanhe os posts pelo seu leitor de feeds.</p>
                        <p><a class="button" href="{{ route('feed', absolute: false) }}">Assinar o RSS</a></p>
                    </div>
                </details>
            </section>
        </aside>
    </div>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; {{ now()->year }} {{ $blog['author'] }} &middot; {{ $blog['name'] }}</p>
            <p class="site-footer__note">Escrito em Markdown, servido pela Cloudflare. <a href="{{ route('feed', absolute: false) }}">RSS</a></p>
        </div>
    </footer>
</body>
</html>
