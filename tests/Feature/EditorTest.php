<?php

namespace Tests\Feature;

use App\Blog\ContentRepository;
use App\Models\Post;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class EditorTest extends TestCase
{
    private string $code;

    private string $mediaDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        // O código de teste existe só em memória: nada é escrito no repositório.
        $this->code = Str::random(16);
        $this->mediaDirectory = sys_get_temp_dir().'/blog-editor-test-'.Str::random(8);

        config([
            'blog.editor.code_hash' => Hash::make($this->code),
            'blog.media.directory' => $this->mediaDirectory,
            'blog.media.url_prefix' => '/images/posts',
        ]);

        File::ensureDirectoryExists($this->mediaDirectory, 0755, true);
    }

    protected function tearDown(): void
    {
        // O driver de cache em memória persiste entre testes do mesmo processo.
        Cache::flush();
        File::deleteDirectory($this->mediaDirectory);

        parent::tearDown();
    }

    public function test_area_exige_desbloqueio_e_pode_ser_bloqueada(): void
    {
        $this->get(route('editor.posts.index'))
            ->assertRedirect(route('editor.unlock'));

        $this->post(route('editor.unlock.store'), ['code' => 'errado'])
            ->assertSessionHasErrors('code');

        $this->unlock();

        $this->get(route('editor.posts.index'))->assertOk()->assertSee('Posts');

        $this->post(route('editor.lock'))->assertRedirect(route('editor.unlock'));

        $this->get(route('editor.posts.index'))->assertRedirect(route('editor.unlock'));
    }

    public function test_desbloqueio_tem_limite_de_tentativas(): void
    {
        config(['blog.editor.attempts_per_minute' => 2]);

        for ($i = 0; $i < 2; $i++) {
            $this->post(route('editor.unlock.store'), ['code' => 'errado'])
                ->assertSessionHasErrors('code');
        }

        $this->post(route('editor.unlock.store'), ['code' => $this->code])
            ->assertStatus(429);
    }

    public function test_crud_de_posts_no_banco_e_rascunhos(): void
    {
        $this->unlock();

        $this->post(route('editor.posts.store'), $this->postData(['title' => 'Post novo', 'slug' => 'post-novo']))
            ->assertRedirect();

        $this->assertDatabaseHas('posts', ['slug' => 'post-novo', 'title' => 'Post novo', 'draft' => false]);

        $post = Post::query()->where('slug', 'post-novo')->firstOrFail();
        $this->get(route('editor.posts.edit', $post))->assertOk()->assertSee('Post novo');
        $this->get(route('editor.posts.index'))->assertOk()->assertSee('Post novo');

        $this->put(route('editor.posts.update', $post), $this->postData([
            'title' => 'Post editado',
            'slug' => 'post-novo',
            'draft' => true,
        ]))->assertRedirect();

        $this->assertDatabaseHas('posts', ['slug' => 'post-novo', 'title' => 'Post editado', 'draft' => true]);
        $this->assertDatabaseHas('tags', ['slug' => 'laravel']);

        $this->delete(route('editor.posts.destroy', $post))->assertRedirect(route('editor.posts.index'));
        $this->assertDatabaseMissing('posts', ['slug' => 'post-novo']);
    }

    public function test_slug_duplicado_e_rejeitado(): void
    {
        $this->unlock();

        $data = $this->postData(['title' => 'Primeiro', 'slug' => 'igual']);

        $this->post(route('editor.posts.store'), $data)->assertRedirect();
        $this->post(route('editor.posts.store'), $data)->assertSessionHasErrors('slug');
    }

    public function test_preview_usa_renderizacao_do_site_sem_gravar(): void
    {
        $this->unlock();

        $before = Post::count();

        $this->post(route('editor.posts.preview'), $this->postData([
            'body' => "# Um título\n\n## Seção um\n\nTexto.",
        ]))->assertOk()->assertSee('Seção um');

        $this->assertSame($before, Post::count());
    }

    public function test_upload_de_capa_exige_texto_alternativo(): void
    {
        $this->unlock();

        $this->post(route('editor.media.store'), [
            'image' => UploadedFile::fake()->image('capa.png', 10, 10),
        ])->assertSessionHasErrors('alt');

        $this->post(route('editor.media.store'), [
            'image' => UploadedFile::fake()->image('capa.png', 10, 10),
            'alt' => 'Capa do post',
        ])->assertRedirect()->assertSessionHasInput('cover_path');

        $this->assertDatabaseHas('media', ['alt' => 'Capa do post']);
    }

    public function test_rotas_de_escrita_recusam_sem_sessao_e_possuem_csrf(): void
    {
        $post = Post::create([
            'slug' => 'existente',
            'title' => 'Existente',
            'body' => 'Corpo.',
            'draft' => false,
            'toc' => true,
        ]);

        $this->post(route('editor.posts.store'), $this->postData())
            ->assertRedirect(route('editor.unlock'));

        $this->put(route('editor.posts.update', $post), $this->postData())
            ->assertRedirect(route('editor.unlock'));

        $this->delete(route('editor.posts.destroy', $post))
            ->assertRedirect(route('editor.unlock'));

        $this->getJson(route('editor.posts.index'))
            ->assertStatus(403);

        $editorGroup = app('router')->getMiddlewareGroups()['editor'] ?? [];
        $this->assertContains(PreventRequestForgery::class, $editorGroup);

        foreach (['editor.unlock.store', 'editor.posts.store', 'editor.posts.update', 'editor.posts.destroy', 'editor.media.store'] as $routeName) {
            $middleware = Route::getRoutes()->getByName($routeName)?->gatherMiddleware() ?? [];
            $this->assertContains(
                'editor',
                $middleware,
                "Rota {$routeName} deve usar o grupo editor com CSRF."
            );
        }
    }

    public function test_slug_e_validado_e_editor_nao_grava_em_content_posts(): void
    {
        $this->unlock();

        $postsDir = sys_get_temp_dir().'/blog-content-posts-'.Str::random(8);
        File::ensureDirectoryExists($postsDir, 0755, true);
        config(['blog.paths.posts' => $postsDir]);

        try {
            $this->post(route('editor.posts.store'), $this->postData([
                'slug' => '../invasao',
            ]))->assertSessionHasErrors('slug');

            $this->post(route('editor.posts.store'), $this->postData([
                'title' => 'Título Gerado Automaticamente',
                'slug' => '',
            ]))->assertRedirect();

            $this->assertDatabaseHas('posts', ['slug' => 'titulo-gerado-automaticamente']);
            $this->assertSame([], File::files($postsDir));
        } finally {
            File::deleteDirectory($postsDir);
        }
    }

    public function test_importacao_de_markdown_para_o_banco_e_leitura_via_repositorio(): void
    {
        $baseDir = sys_get_temp_dir().'/blog-import-test-'.Str::random(8);
        $postsDir = $baseDir.'/posts';
        $pagesDir = $baseDir.'/pages';
        File::ensureDirectoryExists($postsDir, 0755, true);
        File::ensureDirectoryExists($pagesDir, 0755, true);

        File::put($postsDir.'/2026-11-26-Buscando-bares-de-SP.md', <<<'MD'
---
title: "Buscando o bar para o Date perfeito"
description: "Guia de bares"
date: 2026-11-26
tags: [sp, bares]
draft: true
---

Texto do rascunho.
MD);

        File::put($pagesDir.'/sobre.md', <<<'MD'
---
title: Sobre
description: Quem escreve
---

Página sobre mim.
MD);

        try {
            $this->artisan('blog:import', ['--posts' => $postsDir, '--pages' => $pagesDir])
                ->assertSuccessful();

            // Idempotência: rodar de novo não duplica registros.
            $this->artisan('blog:import', ['--posts' => $postsDir, '--pages' => $pagesDir])
                ->assertSuccessful();

            $this->assertSame(1, Post::query()->where('slug', 'buscando-bares-de-sp')->count());
            $this->assertDatabaseHas('posts', [
                'slug' => 'buscando-bares-de-sp',
                'title' => 'Buscando o bar para o Date perfeito',
                'draft' => true,
            ]);
            $this->assertDatabaseHas('pages', ['slug' => 'sobre', 'title' => 'Sobre']);

            config(['blog.show_drafts' => false]);
            $this->app->forgetInstance(ContentRepository::class);
            $repo = app(ContentRepository::class);

            $this->assertNull($repo->post('buscando-bares-de-sp'));
            $this->assertNotNull($repo->page('sobre'));

            config(['blog.show_drafts' => true]);
            $this->app->forgetInstance(ContentRepository::class);
            $this->assertNotNull(app(ContentRepository::class)->post('buscando-bares-de-sp'));
        } finally {
            File::deleteDirectory($baseDir);
        }
    }

    public function test_build_estatico_nao_inclui_rotas_do_editor(): void
    {
        $output = sys_get_temp_dir().'/blog-build-editor-'.Str::random(8);

        try {
            $this->artisan('blog:build', ['--output' => $output])->assertSuccessful();

            $this->assertDirectoryDoesNotExist($output.'/editor');
            $this->assertFileDoesNotExist($output.'/editor.html');
        } finally {
            File::deleteDirectory($output);
        }
    }

    public function test_sessao_do_editor_expira_por_inatividade(): void
    {
        $this->unlock();

        $key = (string) config('blog.editor.session_key');
        $state = session($key);
        $state['last_activity'] = now()->subMinutes(31)->timestamp;
        session([$key => $state]);

        $this->get(route('editor.posts.index'))->assertRedirect(route('editor.unlock'));
    }

    public function test_upload_recusa_arquivo_nao_imagem_e_acima_do_limite(): void
    {
        $this->unlock();

        config(['blog.editor.max_upload_kb' => 1]);

        $this->post(route('editor.media.store'), [
            'image' => UploadedFile::fake()->create('virus.txt', 1),
            'alt' => 'Arquivo',
        ])->assertSessionHasErrors('image');

        $this->post(route('editor.media.store'), [
            'image' => UploadedFile::fake()->image('grande.png', 1200, 1200),
            'alt' => 'Imagem grande',
        ])->assertSessionHasErrors('image');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function postData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Post de teste',
            'slug' => 'post-de-teste',
            'description' => 'Descrição',
            'published_at' => now()->toDateString(),
            'tags' => 'laravel, markdown',
            'draft' => false,
            'toc' => true,
            'body' => "Conteúdo do post.\n\n## Detalhes\n\nMais texto.",
        ], $overrides);
    }

    private function unlock(): void
    {
        $this->post(route('editor.unlock.store'), ['code' => $this->code])
            ->assertRedirect(route('editor.posts.index'));
    }
}
