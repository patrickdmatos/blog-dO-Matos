<?php

namespace App\Blog;

/**
 * Transforma a lista plana de títulos (h1 a h6) em uma árvore: cada título
 * fica dentro do título anterior de nível menor. Níveis pulados (h2 -> h4)
 * não quebram a estrutura.
 */
final class TocTree
{
    /**
     * @param  list<array{level:int, id:string, text:string}>  $headings
     * @return list<array{level:int, id:string, text:string, children:list<mixed>}>
     */
    public static function build(array $headings): array
    {
        $root = ['children' => []];
        $stack = [&$root];
        $levels = [0];

        foreach ($headings as $heading) {
            while (count($stack) > 1 && end($levels) >= $heading['level']) {
                array_pop($stack);
                array_pop($levels);
            }

            $parent = &$stack[array_key_last($stack)];
            $parent['children'][] = $heading + ['children' => []];
            $last = array_key_last($parent['children']);

            $stack[] = &$parent['children'][$last];
            $levels[] = $heading['level'];
            unset($parent);
        }

        return $root['children'];
    }
}
