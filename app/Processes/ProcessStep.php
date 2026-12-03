<?php

namespace App\Processes;

use App\Flow\Block;
use App\Flow\BlockEdge;
use App\Flow\BlockVariant;
use Carbon\CarbonInterface;

final readonly class ProcessStep implements Block
{
    /**
     * @param  list<array{when: ?string, next: ?string}>  $cases
     */
    public function __construct(
        public string $key,
        public ?StepType $type,
        public ?string $title,
        public ?string $channel,
        public ?string $duration,
        public ?string $next,
        public ?string $yes,
        public ?string $no,
        public array $cases,
    ) {}

    public static function fromArray(string $key, mixed $raw): self
    {
        if (! is_array($raw)) {
            return new self($key, null, null, null, null, null, null, null, []);
        }

        $cases = [];

        if (is_array($raw['cases'] ?? null)) {
            foreach ($raw['cases'] as $case) {
                $cases[] = [
                    'when' => is_array($case) && is_string($case['when'] ?? null) ? $case['when'] : null,
                    'next' => is_array($case) && is_string($case['next'] ?? null) ? $case['next'] : null,
                ];
            }
        }

        return new self(
            key: $key,
            type: is_string($raw['type'] ?? null) ? StepType::tryFrom($raw['type']) : null,
            title: is_string($raw['title'] ?? null) ? $raw['title'] : null,
            channel: is_string($raw['channel'] ?? null) ? $raw['channel'] : null,
            duration: is_string($raw['duration'] ?? null) ? $raw['duration'] : null,
            next: is_string($raw['next'] ?? null) ? $raw['next'] : null,
            yes: is_string($raw['yes'] ?? null) ? $raw['yes'] : null,
            no: is_string($raw['no'] ?? null) ? $raw['no'] : null,
            cases: $cases,
        );
    }

    public function blockId(): string
    {
        return 'step-'.$this->key;
    }

    public function blockTitle(): string
    {
        return $this->title ?? $this->key;
    }

    public function blockSubtitle(): ?string
    {
        return match ($this->type) {
            StepType::Action => $this->channel,
            StepType::Wait => $this->duration,
            StepType::SwitchStep => count($this->cases).' cases',
            default => null,
        };
    }

    public function blockIcon(): string
    {
        return $this->channel ?? $this->type?->value ?? 'unknown';
    }

    public function blockDate(): ?CarbonInterface
    {
        return null;
    }

    public function blockVariant(): BlockVariant
    {
        return match ($this->type) {
            StepType::Condition, StepType::SwitchStep => BlockVariant::Dark,
            default => BlockVariant::Light,
        };
    }

    public function blockEdges(): array
    {
        $edges = [];
        $source = $this->blockId();

        if ($this->filled($this->next)) {
            $edges[] = new BlockEdge($source, 'step-'.$this->next);
        }

        if ($this->filled($this->yes)) {
            $edges[] = new BlockEdge($source, 'step-'.$this->yes, 'yes');
        }

        if ($this->filled($this->no)) {
            $edges[] = new BlockEdge($source, 'step-'.$this->no, 'no');
        }

        foreach ($this->cases as $case) {
            if ($this->filled($case['next'] ?? null)) {
                $edges[] = new BlockEdge($source, 'step-'.$case['next'], $case['when'] ?? null);
            }
        }

        return $edges;
    }

    private function filled(?string $value): bool
    {
        return is_string($value) && $value !== '';
    }
}
