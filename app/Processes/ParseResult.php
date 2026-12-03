<?php

namespace App\Processes;

final readonly class ParseResult
{
    /**
     * @param  array<int, ValidationError>  $errors
     */
    public function __construct(
        public mixed $data,
        public array $errors,
    ) {}

    public function parsed(): bool
    {
        return $this->errors === [];
    }
}
