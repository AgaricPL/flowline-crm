<?php

namespace App\Flow;

final class BlockGraph
{
    /**
     * @param  iterable<Block>  $blocks
     * @return array{nodes: array<int, array<string, mixed>>, edges: array<int, array<string, mixed>>}
     */
    public static function fromBlocks(iterable $blocks): array
    {
        $list = [];

        foreach ($blocks as $block) {
            $list[] = $block;
        }

        $ids = [];
        $nodes = [];

        foreach ($list as $block) {
            $ids[$block->blockId()] = true;
            $nodes[] = [
                'id' => $block->blockId(),
                'title' => $block->blockTitle(),
                'subtitle' => $block->blockSubtitle(),
                'icon' => $block->blockIcon(),
                'date' => $block->blockDate()?->toIso8601String(),
                'variant' => $block->blockVariant()->value,
            ];
        }

        $edges = [];

        foreach ($list as $block) {
            foreach ($block->blockEdges() as $edge) {
                if (! isset($ids[$edge->source], $ids[$edge->target])) {
                    continue;
                }

                $edges[] = [
                    'id' => $edge->id(),
                    'source' => $edge->source,
                    'target' => $edge->target,
                    'label' => $edge->label,
                ];
            }
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }
}
