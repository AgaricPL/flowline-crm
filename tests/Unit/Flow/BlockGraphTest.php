<?php

use App\Flow\Block;
use App\Flow\BlockEdge;
use App\Flow\BlockGraph;
use App\Flow\BlockVariant;
use Carbon\CarbonInterface;

it('drops edges that point at a block outside the graph', function () {
    $block = new class implements Block
    {
        public function blockId(): string
        {
            return 'a';
        }

        public function blockTitle(): string
        {
            return 'A';
        }

        public function blockSubtitle(): ?string
        {
            return null;
        }

        public function blockIcon(): string
        {
            return 'customer';
        }

        public function blockDate(): ?CarbonInterface
        {
            return null;
        }

        public function blockVariant(): BlockVariant
        {
            return BlockVariant::Dark;
        }

        public function blockEdges(): array
        {
            return [new BlockEdge('a', 'missing', 'yes')];
        }
    };

    expect(BlockGraph::fromBlocks([$block])['edges'])->toBe([]);
});
