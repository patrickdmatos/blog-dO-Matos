<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExportContentTest extends TestCase
{
    private string $output;

    protected function setUp(): void
    {
        parent::setUp();
        $this->output = sys_get_temp_dir().'/blog-export-'.uniqid();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->output);
        parent::tearDown();
    }

    public function test_exporta_post_com_front_matter_e_corpo(): void
    {
        $this->artisan('blog:export', ['--output' => $this->output, '--slug' => 'segundo'])->assertSuccessful();

        $file = $this->output.'/2026-02-01-segundo.md';
        $this->assertFileExists($file);

        $content = File::get($file);
        $this->assertStringStartsWith("---\n", $content);
        $this->assertStringContainsString('title: ', $content);
        $this->assertStringContainsString("description: 'Descrição personalizada.'", $content);
        $this->assertStringContainsString('draft: false', $content);
        $this->assertFileDoesNotExist($this->output.'/2026-01-10-primeiro.md');
    }

    public function test_exportar_e_importar_de_volta_preserva_o_post(): void
    {
        $original = Post::with('tags')->where('slug', 'primeiro')->firstOrFail();
        $this->artisan('blog:export', ['--output' => $this->output])->assertSuccessful();

        Post::query()->delete();
        $this->artisan('blog:import', ['--posts' => $this->output, '--pages' => $this->output.'/nada'])->assertSuccessful();

        $again = Post::with('tags')->where('slug', 'primeiro')->firstOrFail();
        $this->assertSame($original->title, $again->title);
        $this->assertSame($original->body, $again->body);
        $this->assertSame($original->draft, $again->draft);
        $this->assertSame($original->toc, $again->toc);
        $this->assertSame($original->published_at->toDateString(), $again->published_at->toDateString());
        $this->assertEquals($original->tags->pluck('name')->sort()->values(), $again->tags->pluck('name')->sort()->values());
        $this->assertTrue(Post::where('slug', 'rascunho')->firstOrFail()->draft);
    }

    public function test_nao_sobrescreve_sem_force_e_nao_duplica_arquivo(): void
    {
        File::ensureDirectoryExists($this->output);
        File::put($this->output.'/segundo.md', 'conteudo antigo');

        $this->artisan('blog:export', ['--output' => $this->output, '--slug' => 'segundo'])
            ->expectsOutputToContain('Já existe')
            ->assertSuccessful();

        $this->assertSame('conteudo antigo', File::get($this->output.'/segundo.md'));
        $this->assertFileDoesNotExist($this->output.'/2026-02-01-segundo.md');

        $this->artisan('blog:export', ['--output' => $this->output, '--slug' => 'segundo', '--force' => true])->assertSuccessful();

        $this->assertStringContainsString('title:', File::get($this->output.'/segundo.md'));
        $this->assertFileDoesNotExist($this->output.'/2026-02-01-segundo.md');
    }

    public function test_slug_inexistente_falha(): void
    {
        $this->artisan('blog:export', ['--output' => $this->output, '--slug' => 'nao-existe'])
            ->expectsOutputToContain('Post não encontrado')
            ->assertFailed();
    }

    public function test_lembra_de_versionar_a_capa(): void
    {
        Post::where('slug', 'segundo')->update(['cover_path' => '/images/posts/capa.jpg', 'cover_alt' => 'Uma capa']);

        $this->artisan('blog:export', ['--output' => $this->output, '--slug' => 'segundo'])
            ->expectsOutputToContain('public/images/posts/capa.jpg')
            ->assertSuccessful();

        $this->assertStringContainsString("cover_alt: 'Uma capa'", File::get($this->output.'/2026-02-01-segundo.md'));
    }
}
