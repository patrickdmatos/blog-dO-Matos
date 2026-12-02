<?php

namespace App\Editor;

use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Persiste posts no banco. O slug é sempre validado e normalizado; nenhum
 * caminho de arquivo vem do usuário.
 */
class PostWriter
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Post
    {
        $post = new Post;

        $this->fill($post, $data);

        return $post;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Post $post, array $data): Post
    {
        $this->fill($post, $data, $post);

        return $post;
    }

    public function delete(Post $post): void
    {
        $post->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fill(Post $post, array $data, ?Post $ignore = null): void
    {
        $slug = Str::slug((string) ($data['slug'] ?? ''));

        if ($slug === '' || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw ValidationException::withMessages([
                'slug' => 'Use apenas letras minúsculas, números e hífens.',
            ]);
        }

        $duplicate = Post::query()
            ->where('slug', $slug)
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'slug' => 'Já existe um post com esse slug.',
            ]);
        }

        $coverPath = $this->coverPath($data);
        $coverAlt = $coverPath !== null ? trim((string) ($data['cover_alt'] ?? '')) : null;

        if ($coverPath !== null && $coverAlt === '') {
            throw ValidationException::withMessages([
                'cover_alt' => 'Descreva a imagem de capa para quem usa leitor de tela.',
            ]);
        }

        $post->fill([
            'slug' => $slug,
            'title' => trim((string) $data['title']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'published_at' => CarbonImmutable::createFromFormat(
                '!Y-m-d',
                (string) $data['published_at'],
                (string) config('app.timezone'),
            ),
            'draft' => (bool) ($data['draft'] ?? false),
            'toc' => (bool) ($data['toc'] ?? false),
            'cover_path' => $coverPath,
            'cover_alt' => $coverAlt,
            'body' => trim((string) $data['body']),
        ]);

        $post->save();

        $post->tags()->sync($this->tagIds($data['tags'] ?? []));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function coverPath(array $data): ?string
    {
        $path = trim((string) ($data['cover_path'] ?? ''));

        if ($path === '') {
            return null;
        }

        if (! Media::query()->where('path', $path)->exists()) {
            throw ValidationException::withMessages([
                'cover_path' => 'Envie a imagem de capa novamente.',
            ]);
        }

        return $path;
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
            ->take(10)
            ->map(fn (string $name) => Tag::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            )->getKey())
            ->values()
            ->all();
    }
}
