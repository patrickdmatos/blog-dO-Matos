<?php

namespace App\Console\Commands;

use App\Blog\Markdown\MarkdownRenderer;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

/**
 * Importa os arquivos Markdown atuais para o banco.
 *
 * É o único lugar que ainda lê content/posts e content/pages: em tempo de
 * execução o blog passa a ler somente do banco. A importação é idempotente
 * (updateOrCreate por slug) e pode ser repetida sem duplicar conteúdo.
 */
class ImportContent extends Command
{
    protected $signature = 'blog:import
                            {--posts= : Pasta de posts (padrão: config blog.paths.posts)}
                            {--pages= : Pasta de páginas (padrão: config blog.paths.pages)}';

    protected $description = 'Importa posts e páginas Markdown para o banco do blog';

    public function __construct(private readonly MarkdownRenderer $renderer)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $postsPath = (string) ($this->option('posts') ?: config('blog.paths.posts'));
        $pagesPath = (string) ($this->option('pages') ?: config('blog.paths.pages'));

        $posts = $this->importPosts($postsPath);
        $pages = $this->importPages($pagesPath);

        $this->info("Importação concluída: {$posts} posts, {$pages} páginas.");

        return self::SUCCESS;
    }

    private function importPosts(string $path): int
    {
        if (! File::isDirectory($path)) {
            $this->warn("Pasta de posts não encontrada: {$path}");

            return 0;
        }

        $count = 0;

        foreach (File::files($path) as $file) {
            if (! in_array(strtolower($file->getExtension()), ['md', 'markdown'], true)) {
                continue;
            }

            $raw = (string) File::get($file->getRealPath());
            $front = $this->renderer->render($raw)->frontMatter;
            $name = $file->getBasename('.'.$file->getExtension());

            $slug = Str::slug((string) preg_replace('/^\d{4}-\d{2}-\d{2}-/', '', $name));

            if ($slug === '') {
                $this->warn("Ignorado (slug vazio): {$file->getFilename()}");

                continue;
            }

            $publishedAt = $this->date($front['date'] ?? null) ?? $this->dateFromFilename($name);
            $draft = $this->boolean($front['draft'] ?? false, default: true);

            $post = Post::updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => trim((string) ($front['title'] ?? Str::headline($slug))),
                    'description' => filled($front['description'] ?? null)
                        ? trim((string) $front['description'])
                        : null,
                    'published_at' => $publishedAt,
                    'draft' => $draft,
                    'toc' => $this->boolean($front['toc'] ?? true, default: true),
                    'cover_path' => filled($front['cover'] ?? null) ? (string) $front['cover'] : null,
                    'cover_alt' => filled($front['cover_alt'] ?? null) ? (string) $front['cover_alt'] : null,
                    'body' => trim($this->withoutFrontMatter($raw)),
                ]
            );

            $post->tags()->sync($this->tagIds($front['tags'] ?? []));

            $count++;
        }

        return $count;
    }

    private function importPages(string $path): int
    {
        if (! File::isDirectory($path)) {
            $this->warn("Pasta de páginas não encontrada: {$path}");

            return 0;
        }

        $count = 0;

        foreach (File::files($path) as $file) {
            if (! in_array(strtolower($file->getExtension()), ['md', 'markdown'], true)) {
                continue;
            }

            $raw = (string) File::get($file->getRealPath());
            $front = $this->renderer->render($raw)->frontMatter;
            $slug = Str::slug($file->getBasename('.'.$file->getExtension()));

            Page::updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => trim((string) ($front['title'] ?? Str::headline($slug))),
                    'description' => filled($front['description'] ?? null)
                        ? trim((string) $front['description'])
                        : null,
                    'body' => trim($this->withoutFrontMatter($raw)),
                ]
            );

            $count++;
        }

        return $count;
    }

    /**
     * @return list<int>
     */
    private function tagIds(mixed $value): array
    {
        $names = is_array($value) ? $value : explode(',', (string) $value);

        return collect($names)
            ->map(fn ($name) => Str::lower(trim((string) $name)))
            ->filter()
            ->unique(fn (string $name) => Str::slug($name))
            ->map(fn (string $name) => Tag::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            )->getKey())
            ->values()
            ->all();
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if (is_int($value)) {
                return CarbonImmutable::createFromTimestamp($value);
            }

            if ($value instanceof \DateTimeInterface) {
                return CarbonImmutable::instance($value);
            }

            return CarbonImmutable::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }

    private function dateFromFilename(string $name): ?CarbonImmutable
    {
        if (! preg_match('/^(\d{4}-\d{2}-\d{2})-/', $name, $matches)) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $matches[1]) ?: null;
    }

    private function boolean(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_string($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
        }

        return $default;
    }

    private function withoutFrontMatter(string $markdown): string
    {
        return preg_replace('/\A---\s*\R.*?\R---\s*\R/s', '', $markdown) ?? $markdown;
    }
}
