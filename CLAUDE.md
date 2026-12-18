# CLAUDE.md — Blog do Matos

Blog pessoal pt-BR. Laravel 13 / PHP ^8.3. Conteúdo em Markdown no SQLite; publicado como HTML estático no Cloudflare Pages. Sem Node, sem JS no site, sem build de assets.

Idioma: código ,comentários, mensagens de validação, views e commits em **em inglês**;contéudo do site em **português (pt-BR)**. Siga isso.

## Modelo mental (leia primeiro)
- **Banco SQLite = fonte da verdade.** O site NÃO lê `content/*.md` em runtime. `content/` só alimenta `php artisan blog:import` (idempotente, `updateOrCreate` por slug; sobrescreve edições do editor; não apaga).
- Dois modos de rodar o mesmo código: **dinâmico** (`artisan serve`, tem `/editor`) e **estático** (`blog:build` chama o kernel HTTP para cada rota e grava em `dist/`; nunca inclui `/editor/*`).
- Rotas públicas: SEM sessão, cookies ou CSRF (removidos em `bootstrap/app.php`). Teste garante: nenhuma resposta define cookie. Não adicione middleware de sessão ao grupo `web`.
- Grupo de middleware `editor` (sessão+CSRF+cookies) + alias `editor.access` só nas rotas `/editor`.

## Mapa de arquivos
| Tarefa | Arquivo |
|---|---|
| Rotas (pública + editor) | `routes/web.php` (`/{slug}` página é a última rota pública) |
| Config do blog/editor/mídia/menu | `config/blog.php` (env `BLOG_*`) |
| Middleware, grupos, comandos registrados | `bootstrap/app.php` |
| Bindings (renderer/repo singletons), `$blog` global nas views | `app/Providers/AppServiceProvider.php` |
| Leitura do banco → objetos de view, cache, tags, vizinhos, avisos de alt | `app/Blog/ContentRepository.php` |
| DTO imutável de post/página usado nas views | `app/Blog/Post.php` (`Tag::slug()` em `app/Blog/Tag.php`) |
| Markdown→HTML (CommonMark, GFM, footnotes, anchors) | `app/Blog/Markdown/MarkdownRenderer.php` (`VERSION` invalida cache: incremente ao mudar o parser) |
| Sanitização HTML (allowlist DOM) | `app/Blog/Markdown/HtmlSanitizer.php` |
| Realce de código / slug ASCII | `HighlightedCodeRenderer.php`, `AsciiSlugNormalizer.php` |
| Controller público | `app/Http/Controllers/BlogController.php` |
| Editor: auth/CRUD/upload | `app/Http/Controllers/Editor/{Auth,Editor,Media}Controller.php` |
| Editor: gate de permissão e idle | `app/Http/Middleware/EnsureEditorAccess.php` |
| Editor: validação / persistência | `app/Http/Requests/PostRequest.php`, `app/Editor/PostWriter.php` |
| Models Eloquent | `app/Models/{Post,Page,Tag,Media}.php` (`Post::published()` scope; route key = `slug`) |
| Import `.md`→DB / export DB→`.md` (inverso; só posts) | `app/Console/Commands/{Import,Export}Content.php` |
| Export estático + `_headers` | `app/Console/Commands/BuildStaticSite.php` |
| Views públicas | `resources/views/blog/*.blade.php` (index, show, tag, tags, page, feed, sitemap) |
| Layout (rail, main, side, statusbar) / partials | `resources/views/components/{layout,post-list,post-meta,tag-list,toc-tree}.blade.php` |
| Índice do post: painel lateral (3+ títulos h1–h6, respeita `toc`); árvore em `app/Blog/TocTree.php`; título de destino pisca via `:target` (CSS puro, 350 ms por estado, sem piscar em `prefers-reduced-motion`) | `layout.blade.php` (prop `toc`), `show.blade.php`, `public/css/app.css` |
| Views do editor | `resources/views/editor/**` |
| CSS único (sem build). Tema escuro retro-futurista (Cowboy Bebop). **Regra: nenhum gap > 1px entre blocos** (grade com `gap:1px` sobre fundo `--line`; painéis colados). Abas de navegação na lateral esquerda (`.rail`), sem barra superior; no celular viram barra inferior | `public/css/app.css` |
| Migrations | `database/migrations/2026_11_30_00000{1..5}_*` (posts, pages, tags, post_tag, media) |
| CI/CD | `.github/workflows/deploy.yml`; `wrangler.toml` |

## Stack
laravel/framework 13, league/commonmark 2.10 (extensões GFM, FrontMatter, HeadingPermalink, ExternalLink, Footnote, DescriptionList, Attributes), symfony/yaml, tempest/highlight (realce server-side), laravel/pint, PHPUnit 12. Blade puro. SQLite. Deploy: GitHub Actions → Wrangler → Cloudflare Pages.

## Domínio / rotas
- Públicas: `/`, `/pagina/{n}`, `/posts/{slug}`, `/tags`, `/tags/{tag}`, `/{slug}` (Page), `/feed.xml`, `/sitemap.xml`, `/robots.txt`. Slugs: `[a-z0-9-]+`. Fora disso → 404 (`errors/404`).
- Editor (`/editor/…`): `unlock` (GET/POST), `lock`, `posts` CRUD, `posts/preview`, `media` (upload). Código único → hash bcrypt em `BLOG_EDITOR_CODE_HASH`; sessão guarda permissão `write`; expira por inatividade; rate limit + lockout progressivo por IP.
- Post visível = `draft=false`, `published_at` não nulo e `<= now()`. `BLOG_SHOW_DRAFTS` libera rascunhos só no modo dinâmico; `blog:build` só inclui com `--drafts`.
- Páginas avulsas (`pages`) são editadas só via arquivo + import (editor não as cobre).
- Slug de post vem do nome do arquivo (sem prefixo de data) no import; `updated` é derivado de `updated_at > created_at`.

## Comandos
```
php artisan migrate && php artisan blog:import   # preparar banco (CI faz isso)
php artisan blog:export [--slug= --output= --force]  # DB → content/posts/*.md
php artisan serve                                # dev
php artisan blog:build [--url= --output= --drafts]  # gera dist/ (apaga a pasta antes)
php artisan test                                 # 34 testes, DB sqlite :memory:
vendor/bin/pint                                  # formatação
```
Não existe comando de hash do editor. Gerar: `php -r 'echo password_hash("CODIGO", PASSWORD_BCRYPT);'` e pôr em `.env` entre aspas simples.

## Testes
`tests/TestCase.php`: `RefreshDatabase`, aponta `blog.paths.*` para `tests/Fixtures/content`, roda `blog:import`, desliga cache e `show_drafts`. Feature: `BlogTest` (público), `EditorTest` (auth/CRUD/upload/CSRF/import), `BuildStaticSiteTest` (dist). Unit: `MarkdownRendererTest`, `HtmlSanitizerTest`. Rode `php artisan test --filter=Nome` para foco.

## Convenções e armadilhas
- HTML embutido no Markdown é permitido, mas SEMPRE passa por `HtmlSanitizer`; ao liberar tag/atributo, edite a allowlist e teste em `HtmlSanitizerTest`.
- Acessibilidade é requisito: imagem de capa exige `cover_alt`; upload exige `alt`; links externos não abrem em nova aba; manter skip link, foco visível e HTML semântico nas views.
- Cache de render: chave `blog:md:v{VERSION}:sha1(body)`; arrays, não objetos (cache do Laravel não desserializa classes).
- `ContentRepository::hasTable()` evita erro quando o SQLite não existe/não migrou → retorna vazio (build "passa" com 0 posts; checar a contagem na saída).
- Imagens de capa vão para `public/images/posts` (gravável); `blog:build` copia `public/` para `dist/` (exceto `index.php`, `.htaccess`, `hot`, `storage`).
- Nunca versionar `.env`, `database/*.sqlite`, `dist/`, códigos de acesso. `.claude/` está untracked.
- Qualquer mudança de rota pública deve refletir em `BuildStaticSite::uris()`.
- CODEOWNERS exige aprovação do dono nos PRs; branch de trabalho `development`, principal `main`.

## Estado atual
Único post em `content/posts` está `draft: true`; só a página `sobre` é publicada. Posts criados só no editor não chegam ao CI (banco não versionado) → `php artisan blog:export --slug=X` gera o `.md` em `content/posts` para commitar (ou deploy manual via `wrangler`). Detalhes de uso e deploy: `README.md`.
