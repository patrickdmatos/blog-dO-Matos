<?php

namespace Tests\Unit;

use App\Blog\Markdown\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    private HtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        $this->sanitizer = new HtmlSanitizer;
    }

    public function test_link_que_abre_nova_aba_ignora_rel_opener(): void
    {
        $html = $this->sanitizer->sanitize(
            '<a href="https://example.test" target="_blank" rel="opener">Saiba mais</a>'
        );

        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringNotContainsString('rel="opener"', $html);
    }

    public function test_urls_perigosas_e_elementos_ativos_sao_removidos(): void
    {
        $html = $this->sanitizer->sanitize(
            '<a href="javascript:alert(1)">x</a>'
            .'<a href="//example.test">y</a>'
            .'<img src="data:text/html;base64,PHNjcmlwdD4=" alt="z">'
            .'<svg onload="alert(1)">q</svg>'
            .'<script>alert(1)</script>'
        );

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('//example.test', $html);
        $this->assertStringNotContainsString('data:', $html);
        $this->assertStringNotContainsString('<svg', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onload', $html);
    }

    public function test_atributo_cite_com_url_perigosa_e_removido(): void
    {
        $html = $this->sanitizer->sanitize(
            '<blockquote cite="javascript:alert(1)">x</blockquote>'
            .'<q cite="//example.test">y</q>'
        );

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('//example.test', $html);
    }

    public function test_input_e_sempre_checkbox_desabilitado(): void
    {
        $html = $this->sanitizer->sanitize('<input type="password" placeholder="x">');

        $this->assertStringContainsString('type="checkbox"', $html);
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringNotContainsString('password', $html);
        $this->assertStringNotContainsString('placeholder', $html);
    }
}
