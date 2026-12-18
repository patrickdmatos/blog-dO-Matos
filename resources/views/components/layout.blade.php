@props([
    'title' => null,
    'description' => null,
    'type' => 'website',
    'image' => null,
    'published' => null,
    'toc' => [],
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
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#0b0b0d">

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

    <div class="shell">
        {{-- Abas de atalho coladas na lateral da tela (sem barra superior). --}}
        <nav class="rail" aria-label="Principal">
            <a class="rail__brand" href="{{ route('home', absolute: false) }}" @if ($path === '/') aria-current="page" @endif>{{ $blog['name'] }}</a>
            <ul class="rail__tabs">
                @foreach ($blog['menu'] as $item)
                    @php
                        $href = isset($item['route']) ? route($item['route'], absolute: false) : $item['url'];
                        $active = $href === '/' ? $path === '/' : str_starts_with($path, $href);
                    @endphp
                    <li><a href="{{ $href }}" @if ($active) aria-current="page" @endif>{{ $item['label'] }}</a></li>
                @endforeach
                <li class="rail__rss"><a href="{{ route('feed', absolute: false) }}">RSS</a></li>
            </ul>
        </nav>

        <main id="conteudo" class="site-main" tabindex="-1">
            {{ $slot }}
        </main>

        <aside class="side" aria-label="Informações do blog">
            <section class="panel" aria-labelledby="painel-sobre">
                <h2 class="panel__title" id="painel-sobre">Transmissão</h2>
                <div class="panel__body">
                    <p>{{ $blog['description'] }}</p>
                </div>
            </section>

            <section class="panel" aria-labelledby="painel-assine">
                <h2 class="panel__title" id="painel-assine">Assine</h2>
                <div class="panel__body">
                    <p>Acompanhe os posts pelo seu leitor de feeds.</p>
                    <p><a class="button" href="{{ route('feed', absolute: false) }}">Assinar o RSS</a></p>
                </div>
            </section>

            {{-- Índice do post: aparece só quando a página informa os títulos. --}}
            @if (count($toc) >= 3)
                <nav class="panel panel--toc" aria-labelledby="painel-indice">
                    <h2 class="panel__title" id="painel-indice">Índice</h2>
                    <x-toc-tree :items="\App\Blog\TocTree::build($toc)" />
                </nav>
            @endif

            <div class="side__fill" aria-hidden="true"></div>
        </aside>

        <footer class="statusbar">
            <p>&copy; {{ now()->year }} {{ $blog['author'] }} &middot; {{ $blog['name'] }}</p>
            <p>Escrito em Markdown. <a href="{{ route('feed', absolute: false) }}">RSS</a> &middot; See you, space cowboy…</p>
        </footer>
    </div>
</body>
</html>
