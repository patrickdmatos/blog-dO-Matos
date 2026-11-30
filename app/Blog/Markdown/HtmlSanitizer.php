<?php

namespace App\Blog\Markdown;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitiza o HTML produzido pelo Markdown (inclusive conteúdo escrito no
 * editor) com uma lista de permissões. Remove scripts, manipuladores de
 * evento e URLs perigosas, preservando a marcação semântica do blog.
 */
final class HtmlSanitizer
{
    /** @var array<string, list<string>> */
    private const ALLOWED = [
        'p' => [],
        'br' => [],
        'hr' => [],
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'h4' => [],
        'h5' => [],
        'h6' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        's' => [],
        'del' => ['cite', 'datetime'],
        'ins' => ['cite', 'datetime'],
        'mark' => [],
        'small' => [],
        'sub' => [],
        'sup' => [],
        'code' => ['data-lang'],
        'pre' => ['data-lang', 'tabindex'],
        'kbd' => [],
        'samp' => [],
        'var' => [],
        'span' => [],
        'div' => [],
        'blockquote' => ['cite'],
        'q' => ['cite'],
        'cite' => [],
        'ul' => ['type'],
        'ol' => ['start', 'reversed', 'type'],
        'li' => ['value'],
        'dl' => [],
        'dt' => [],
        'dd' => [],
        'table' => [],
        'thead' => [],
        'tbody' => [],
        'tfoot' => [],
        'tr' => [],
        'th' => ['colspan', 'rowspan', 'scope', 'align'],
        'td' => ['colspan', 'rowspan', 'align'],
        'a' => ['href', 'rel', 'target'],
        'img' => ['src', 'alt', 'width', 'height', 'loading', 'decoding'],
        'figure' => [],
        'figcaption' => [],
        'details' => ['open'],
        'summary' => [],
        'abbr' => [],
        'time' => ['datetime'],
        'input' => ['type', 'checked', 'disabled'],
        'section' => [],
        'article' => [],
        'header' => [],
        'footer' => [],
        'aside' => [],
        'nav' => [],
    ];

    /** Tags removidas por inteiro, junto com o conteúdo. */
    private const DROP = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'textarea',
        'select', 'button', 'link', 'meta', 'base', 'applet', 'frame',
        'frameset', 'template', 'noscript', 'svg', 'math',
    ];

    private const GLOBAL_ATTRS = [
        'class', 'id', 'title', 'lang', 'dir', 'role', 'tabindex',
    ];

    public function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><div data-sanitizer-root>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return '';
        }

        $root = $document->getElementsByTagName('div')->item(0);

        if (! $root instanceof DOMElement) {
            return '';
        }

        $this->cleanChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    private function cleanChildren(DOMNode $node): void
    {
        $child = $node->firstChild;

        while ($child !== null) {
            $next = $child->nextSibling;

            if ($child instanceof DOMComment) {
                $node->removeChild($child);
            } elseif ($child instanceof DOMElement) {
                $this->cleanElement($node, $child);
            }

            $child = $next;
        }
    }

    private function cleanElement(DOMNode $parent, DOMElement $element): void
    {
        $tag = strtolower($element->tagName);

        if (in_array($tag, self::DROP, true)) {
            $parent->removeChild($element);

            return;
        }

        if (! array_key_exists($tag, self::ALLOWED)) {
            // Tag desconhecida (ex.: <font>): mantém o texto/filhos.
            $this->cleanChildren($element);

            while ($element->firstChild !== null) {
                $parent->insertBefore($element->firstChild, $element);
            }

            $parent->removeChild($element);

            return;
        }

        $this->cleanAttributes($element, $tag);
        $this->cleanChildren($element);
    }

    private function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_merge(self::GLOBAL_ATTRS, self::ALLOWED[$tag]);

        for ($i = $element->attributes->length - 1; $i >= 0; $i--) {
            $attribute = $element->attributes->item($i);

            if (! $attribute instanceof \DOMAttr) {
                continue;
            }

            $name = strtolower($attribute->name);
            $value = trim($attribute->value);

            $keep = in_array($name, $allowed, true)
                || str_starts_with($name, 'aria-')
                || ($tag === 'a' && $name === 'target' && $value === '_blank');

            if (! $keep) {
                $element->removeAttribute($attribute->name);

                continue;
            }

            if (in_array($name, ['href', 'src', 'cite'], true) && ! $this->isSafeUrl($value)) {
                $element->removeAttribute($attribute->name);
            }

        }

        // <input> só existe para as listas de tarefas do GFM: uma caixa
        // desabilitada, sem name/value e sem qualquer outro tipo.
        if ($tag === 'input') {
            $element->setAttribute('type', 'checkbox');
            $element->setAttribute('disabled', 'disabled');
        }

        // Mesmo que o autor tenha enviado rel="opener" (ou qualquer outro
        // valor), um link que abre nova aba nunca deve receber acesso à aba
        // que o abriu: tabnabbing.
        if (strtolower((string) $element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function isSafeUrl(string $url): bool
    {
        $url = trim($url);

        if ($url === '') {
            return false;
        }

        // Protocolo-relativo pode apontar para qualquer host: não permitimos.
        if (str_starts_with($url, '//')) {
            return false;
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url, $match)) {
            return in_array(strtolower($match[0]), ['http:', 'https:', 'mailto:', 'tel:'], true);
        }

        // Caminho relativo, âncora ou consulta.
        return str_starts_with($url, '/')
            || str_starts_with($url, '#')
            || str_starts_with($url, '?')
            || str_starts_with($url, './')
            || str_starts_with($url, '../')
            || ! str_contains($url, ':');
    }
}
