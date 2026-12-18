<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;

/**
 * Exporta posts do banco (ex.: escritos no editor) para arquivos Markdown em
 * content/posts, no formato que o blog:import lê de volta. É o caminho para
 * versionar um post no git e publicá-lo pelo CI.
 */
class ExportContent extends Command
{
    protected $signature = 'blog:export
                            {--slug= : Exporta apenas o post com este slug}
                            {--output= : Pasta de destino (padrão: config blog.paths.posts)}
                            {--force : Sobrescreve arquivos que já existem}';

    protected $description = 'Exporta posts do banco para arquivos Markdown em content/posts';

    public function handle(): int
    {
        $output = rtrim((string) ($this->option('output') ?: config('blog.paths.posts')), '/\\');

        $query = Post::query()->with('tags')->orderBy('published_at')->orderBy('id');

        if ($slug = $this->option('slug')) {
            $query->where('slug', $slug);
        }

        $posts = $query->get();

        if ($posts->isEmpty()) {
            $this->error($slug ? "Post não encontrado: {$slug}" : 'Nenhum post no banco para exportar.');

            return self::FAILURE;
        }

        File::ensureDirectoryExists($output);

        $written = 0;
        $skipped = 0;
        $covers = [];

        foreach ($posts as $post) {
            $existing = $this->existingFile($output, $post->slug);

            if ($existing !== null && ! $this->option('force')) {
                $this->warn('Já existe, ignorado (use --force para sobrescrever): '.basename($existing));
                $skipped++;

                continue;
            }

            $path = $existing ?? $output.'/'.$this->filename($post);
            File::put($path, $this->render($post));
            $this->line('Exportado: '.basename($path));
            $written++;

            if ($post->cover_path) {
                $covers[] = $post->cover_path;
            }
        }

        $this->info("Exportação concluída: {$written} exportado(s), {$skipped} ignorado(s).");

        foreach (array_unique($covers) as $cover) {
            $this->comment("Lembre-se de versionar a imagem de capa: public{$cover}");
        }

        return self::SUCCESS;
    }

    private function filename(Post $post): string
    {
        $prefix = $post->published_at ? $post->published_at->format('Y-m-d').'-' : '';

        return $prefix.$post->slug.'.md';
    }

    private function render(Post $post): string
    {
        $front = array_filter([
            'title' => $post->title,
            'description' => $post->description,
            'date' => $post->published_at?->format('Y-m-d'),
            'tags' => $post->tags->pluck('name')->values()->all(),
            'draft' => $post->draft,
            'toc' => $post->toc,
            'cover' => $post->cover_path,
            'cover_alt' => $post->cover_alt,
        ], fn ($value) => $value !== null && $value !== []);

        // Nível 1: o mapa fica em várias linhas e as tags em lista [a, b].
        return "---\n".Yaml::dump($front, 1, 2)."---\n\n".trim((string) $post->body)."\n";
    }

    /**
     * Arquivo que o blog:import associaria a este slug (com ou sem prefixo
     * de data), para não criar um segundo arquivo do mesmo post.
     */
    private function existingFile(string $directory, string $slug): ?string
    {
        foreach (File::files($directory) as $file) {
            if (! in_array(strtolower($file->getExtension()), ['md', 'markdown'], true)) {
                continue;
            }

            $name = $file->getBasename('.'.$file->getExtension());

            if (Str::slug((string) preg_replace('/^\d{4}-\d{2}-\d{2}-/', '', $name)) === $slug) {
                return $file->getRealPath();
            }
        }

        return null;
    }
}
