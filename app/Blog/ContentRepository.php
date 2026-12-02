<?php

namespace App\Blog;

use App\Blog\Markdown\MarkdownRenderer;
use App\Blog\Markdown\RenderedMarkdown;
use App\Models\Page as PageModel;
use App\Models\Post as PostModel;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Lê posts e páginas do banco e os transforma em objetos Post prontos para
 * as views. O banco é a fonte da verdade; não há leitura de arquivos .md
 * em tempo de execução (a importação é feita pelo comando blog:import).
 */
class ContentRepository
{
    public function __construct(
        private readonly MarkdownRenderer $renderer,
        private readonly Cache $cache,
    ) {}

    /**
     * Posts publicados, do mais recente para o mais antigo.
     *
     * @return Collection<int, Post>
     */
    public function posts(?bool $includeDrafts = null): Collection
    {
        if (! $this->hasTable('posts')) {
            return collect();
        }

        $includeDrafts ??= (bool) config('blog.show_drafts', false);

        $query = PostModel::query()->with('tags');

        if (! $includeDrafts) {
            $query->published();
        }

        return $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PostModel $post) => $this->toPost($post))
            ->values();
    }

    public function post(string $slug): ?Post
    {
        return $this->posts()->first(fn (Post $p) => $p->slug === $slug);
    }

    /**
     * Páginas avulsas (ex.: "sobre").
     *
     * @return Collection<int, Post>
     */
    public function pages(?bool $includeDrafts = null): Collection
    {
        if (! $this->hasTable('pages')) {
            return collect();
        }

        return PageModel::query()
            ->orderBy('slug')
            ->get()
            ->map(fn (PageModel $page) => $this->toPage($page))
            ->values();
    }

    public function page(string $slug): ?Post
    {
        return $this->pages()->first(fn (Post $p) => $p->slug === $slug);
    }

    /**
     * Tags em uso: [slug => ['name' => ..., 'count' => ...]], por nome.
     *
     * @return Collection<string, array{name:string, slug:string, count:int}>
     */
    public function tags(?bool $includeDrafts = null): Collection
    {
        return $this->posts($includeDrafts)
            ->flatMap(fn (Post $p) => $p->tags)
            ->groupBy(fn (string $tag) => Tag::slug($tag))
            ->map(fn (Collection $group, string $slug) => [
                'name' => $group->first(),
                'slug' => $slug,
                'count' => $group->count(),
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);
    }

    /**
     * @return Collection<int, Post>
     */
    public function postsWithTag(string $tagSlug, ?bool $includeDrafts = null): Collection
    {
        return $this->posts($includeDrafts)->filter(fn (Post $p) => $p->hasTag($tagSlug))->values();
    }

    /**
     * Posts vizinhos (para navegação "anterior / próximo").
     *
     * @return array{previous: ?Post, next: ?Post}
     */
    public function neighbours(Post $post): array
    {
        $posts = $this->posts();
        $index = $posts->search(fn (Post $p) => $p->slug === $post->slug);

        if ($index === false) {
            return ['previous' => null, 'next' => null];
        }

        return [
            'previous' => $posts->get($index + 1), // mais antigo
            'next' => $index > 0 ? $posts->get($index - 1) : null, // mais novo
        ];
    }

    /**
     * Avisos de acessibilidade encontrados no conteúdo (ex.: imagem sem alt).
     *
     * @return list<string>
     */
    public function accessibilityWarnings(): array
    {
        $warnings = [];

        foreach (['posts', 'pages'] as $type) {
            foreach ($this->{$type}(true) as $item) {
                foreach ($this->imagesWithoutAlt($item->html) as $src) {
                    $warnings[] = sprintf('%s: imagem "%s" sem texto alternativo', $item->sourcePath, $src);
                }
            }
        }

        return $warnings;
    }

    /**
     * Pré-visualização de um post ainda não salvo, com as mesmas regras de
     * renderização do site. Não grava nada no banco.
     *
     * @param  array<string, mixed>  $data
     */
    public function fromEditorData(array $data): Post
    {
        $doc = $this->renderer->render((string) ($data['body'] ?? ''));
        $date = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            (string) ($data['published_at'] ?? ''),
            (string) config('app.timezone'),
        ) ?: null;

        $tags = is_array($data['tags'] ?? null)
            ? $data['tags']
            : explode(',', (string) ($data['tags'] ?? ''));

        return new Post(
            slug: Str::slug((string) ($data['slug'] ?? 'previa')),
            title: (string) ($data['title'] ?? 'Pré-visualização'),
            description: (string) ($data['description'] ?? Str::limit($doc->summary ?: $doc->plainText, 160)),
            date: $date,
            updated: null,
            tags: array_values(array_filter(array_map('strval', $tags))),
            draft: (bool) ($data['draft'] ?? false),
            html: $doc->html,
            toc: ($data['toc'] ?? true) ? $doc->toc : [],
            readingTime: $this->readingTime($doc),
            cover: filled($data['cover_path'] ?? null) ? (string) $data['cover_path'] : null,
            coverAlt: filled($data['cover_alt'] ?? null) ? (string) $data['cover_alt'] : null,
            sourcePath: 'preview',
            meta: [],
        );
    }

    private function toPost(PostModel $model): Post
    {
        $doc = $this->render((string) $model->body);
        $date = $model->published_at !== null
            ? CarbonImmutable::instance($model->published_at)
            : null;

        $updated = $model->updated_at !== null && $model->created_at !== null && $model->updated_at->gt($model->created_at)
            ? CarbonImmutable::instance($model->updated_at)
            : null;

        return new Post(
            slug: $model->slug,
            title: $model->title,
            description: $model->description ?: Str::limit($doc->summary ?: $doc->plainText, 160),
            date: $date,
            updated: $updated,
            tags: $model->tags->pluck('name')->values()->all(),
            draft: (bool) $model->draft,
            html: $doc->html,
            toc: $model->toc ? $doc->toc : [],
            readingTime: $this->readingTime($doc),
            cover: $model->cover_path,
            coverAlt: $model->cover_alt,
            sourcePath: 'db:post:'.$model->slug,
            meta: [],
        );
    }

    private function toPage(PageModel $model): Post
    {
        $doc = $this->render((string) $model->body);

        return new Post(
            slug: $model->slug,
            title: $model->title,
            description: $model->description ?: Str::limit($doc->summary ?: $doc->plainText, 160),
            date: null,
            updated: null,
            tags: [],
            draft: false,
            html: $doc->html,
            toc: $doc->toc,
            readingTime: $this->readingTime($doc),
            cover: null,
            coverAlt: null,
            sourcePath: 'db:page:'.$model->slug,
            meta: [],
        );
    }

    private function readingTime(RenderedMarkdown $doc): int
    {
        $words = preg_match_all('/[\p{L}\p{N}]+/u', $doc->plainText);
        $wpm = max(1, (int) config('blog.words_per_minute', 200));

        return max(1, (int) ceil($words / $wpm));
    }

    private function render(string $body): RenderedMarkdown
    {
        if (! config('blog.cache', true)) {
            return $this->renderer->render($body);
        }

        $key = 'blog:md:v'.MarkdownRenderer::VERSION.':'.sha1($body);

        // Arrays em vez de objetos: o cache do Laravel não desserializa
        // classes por padrão.
        $data = $this->cache->rememberForever($key, function () use ($body) {
            $r = $this->renderer->render($body);

            return [
                'frontMatter' => $r->frontMatter,
                'html' => $r->html,
                'toc' => $r->toc,
                'plainText' => $r->plainText,
                'summary' => $r->summary,
                'imagesWithoutAlt' => $r->imagesWithoutAlt,
            ];
        });

        return new RenderedMarkdown(...$data);
    }

    /**
     * @return list<string>
     */
    private function imagesWithoutAlt(string $html): array
    {
        if (! preg_match_all('/<img\b[^>]*>/i', $html, $matches)) {
            return [];
        }

        $missing = [];

        foreach ($matches[0] as $tag) {
            if (! preg_match('/\balt\s*=\s*(["\']).*?\1/is', $tag) || preg_match('/\balt\s*=\s*(["\'])\s*\1/is', $tag)) {
                preg_match('/\bsrc\s*=\s*["\']([^"\']*)["\']/i', $tag, $src);
                $missing[] = $src[1] ?? '';
            }
        }

        return $missing;
    }

    /**
     * Evita falha em checkout limpo antes de o banco SQLite existir/migrar.
     */
    private function hasTable(string $table): bool
    {
        try {
            if (config('database.default') === 'sqlite') {
                $database = (string) config('database.connections.sqlite.database');
                if ($database !== ':memory:' && ! is_file($database)) {
                    return false;
                }
            }

            return Schema::hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }
}
