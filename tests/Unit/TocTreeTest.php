<?php

namespace Tests\Unit;

use App\Blog\TocTree;
use PHPUnit\Framework\TestCase;

class TocTreeTest extends TestCase
{
    public function test_agrupa_subtopicos_sob_o_titulo_anterior(): void
    {
        $tree = TocTree::build([
            ['level' => 1, 'id' => 'a', 'text' => 'A'],
            ['level' => 2, 'id' => 'b', 'text' => 'B'],
            ['level' => 3, 'id' => 'c', 'text' => 'C'],
            ['level' => 2, 'id' => 'd', 'text' => 'D'],
            ['level' => 1, 'id' => 'e', 'text' => 'E'],
        ]);

        $this->assertSame(['a', 'e'], array_column($tree, 'id'));
        $this->assertSame(['b', 'd'], array_column($tree[0]['children'], 'id'));
        $this->assertSame(['c'], array_column($tree[0]['children'][0]['children'], 'id'));
        $this->assertSame([], $tree[1]['children']);
    }

    public function test_niveis_pulados_nao_quebram_a_arvore(): void
    {
        $tree = TocTree::build([
            ['level' => 2, 'id' => 'a', 'text' => 'A'],
            ['level' => 4, 'id' => 'b', 'text' => 'B'],
            ['level' => 3, 'id' => 'c', 'text' => 'C'],
        ]);

        $this->assertCount(1, $tree);
        $this->assertSame(['b', 'c'], array_column($tree[0]['children'], 'id'));
    }

    public function test_lista_vazia(): void
    {
        $this->assertSame([], TocTree::build([]));
    }
}
