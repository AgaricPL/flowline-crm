<?php

namespace App\Processes;

final readonly class ValidationError
{
    public function __construct(
        public string $path,
        public string $message,
        public ?int $line = null,
        public string $severity = 'error',
    ) {}

    /**
     * @return array{path: string, message: string, line: int|null, severity: string}
     */
    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'message' => $this->message,
            'line' => $this->line,
            'severity' => $this->severity,
        ];
    }
}
