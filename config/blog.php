<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identidade do blog
    |--------------------------------------------------------------------------
    */

    'name' => env('BLOG_NAME', 'Blog do Matos'),

    'description' => env('BLOG_DESCRIPTION', 'Um blog leve, acessível e escrito em Markdown.'),

    'author' => env('BLOG_AUTHOR', 'Matos'),

    // Idioma usado no atributo lang do HTML e no feed.
    'locale' => env('BLOG_LOCALE', 'pt-BR'),

    // URL pública final (ex.: https://blog.exemplo.com.br). Usada em
    // canonical, Open Graph, feed e sitemap. Pode ser sobrescrita no build.
    'url' => env('BLOG_URL', env('APP_URL', 'http://localhost:8000')),

    /*
    |--------------------------------------------------------------------------
    | Conteúdo
    |--------------------------------------------------------------------------
    |
    | Posts ficam em content/posts e páginas avulsas (ex.: "sobre") em
    | content/pages. Cada arquivo .md pode ter front matter YAML.
    |
    */

    'paths' => [
        'posts' => env('BLOG_POSTS_PATH', base_path('content/posts')),
        'pages' => env('BLOG_PAGES_PATH', base_path('content/pages')),
    ],

    'per_page' => (int) env('BLOG_PER_PAGE', 10),

    // Palavras por minuto usadas no cálculo do tempo de leitura.
    'words_per_minute' => 200,

    // Exibe rascunhos (draft: true) durante o desenvolvimento local.
    // O build estático nunca publica rascunhos.
    'show_drafts' => (bool) env('BLOG_SHOW_DRAFTS', false),

    // Cache do conteúdo já interpretado (invalida sozinho quando o corpo
    // do post muda).
    'cache' => (bool) env('BLOG_CACHE', true),

    /*
    |--------------------------------------------------------------------------
    | Editor de posts
    |--------------------------------------------------------------------------
    |
    | O editor é protegido por um código único. Apenas o hash bcrypt fica no
    | repositório (BLOG_EDITOR_CODE_HASH no .env); o código em si nunca é
    | gravado no git. A permissão "write" dá controle total sobre o conteúdo
    | publicado.
    |
    */

    'editor' => [
        'code_hash' => env('BLOG_EDITOR_CODE_HASH'),
        'session_key' => 'blog_editor',
        'idle_minutes' => (int) env('BLOG_EDITOR_IDLE_MINUTES', 30),
        'attempts_per_minute' => (int) env('BLOG_EDITOR_ATTEMPTS_PER_MINUTE', 5),
        'lockout_minutes' => (int) env('BLOG_EDITOR_LOCKOUT_MINUTES', 15),
        'max_body_kb' => (int) env('BLOG_EDITOR_MAX_BODY_KB', 200),
        'max_upload_kb' => (int) env('BLOG_EDITOR_MAX_UPLOAD_KB', 5120),
    ],

    // Imagens de capa enviadas pelo editor. O diretório precisa ser gravável
    // pelo usuário do PHP (por padrão, public/images/posts).
    'media' => [
        'directory' => env('BLOG_MEDIA_DIRECTORY', public_path('images/posts')),
        'url_prefix' => rtrim(env('BLOG_MEDIA_URL_PREFIX', '/images/posts'), '/'),
    ],


    /*
    |--------------------------------------------------------------------------
    | Navegação principal
    |--------------------------------------------------------------------------
    */

    'menu' => [
        ['label' => 'Início', 'route' => 'home'],
        ['label' => 'Tags', 'route' => 'tags.index'],
        ['label' => 'Sobre', 'url' => '/sobre'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Build estático (Cloudflare Pages)
    |--------------------------------------------------------------------------
    */

    'build' => [
        'output' => env('BLOG_BUILD_OUTPUT', base_path('dist')),
    ],

];
