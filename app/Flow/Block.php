<?php

namespace App\Flow;

use Carbon\CarbonInterface;

interface Block
{
    public function blockId(): string;

    public function blockTitle(): string;

    public function blockSubtitle(): ?string;

    public function blockIcon(): string;

    public function blockDate(): ?CarbonInterface;

    public function blockVariant(): BlockVariant;

    /**
     * @return array<int, BlockEdge>
     */
    public function blockEdges(): array;
}
