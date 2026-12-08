<?php

namespace App\Flow;

final readonly class BlockEdge
{
    public function __construct(
        public string $source,
        public string $target,
        public ?string $label = null,
    ) {}

    public function id(): string
    {
        return "{$this->source}->{$this->target}:{$this->label}";
    }
}
