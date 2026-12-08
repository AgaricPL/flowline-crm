<?php

namespace App\Processes;

final readonly class CheckResult
{
    /**
     * @param  array<int, ValidationError>  $errors
     */
    public function __construct(
        public mixed $data,
        public array $errors,
    ) {}

    public function isValid(): bool
    {
        foreach ($this->errors as $error) {
            if ($error->severity === 'error') {
                return false;
            }
        }

        return true;
    }

    public function isDrawable(): bool
    {
        return is_array($this->data)
            && is_array($this->data['steps'] ?? null)
            && ! array_is_list($this->data['steps'])
            && $this->data['steps'] !== [];
    }

    /**
     * @return array<int, array{path: string, message: string, line: int|null, severity: string}>
     */
    public function errorsArray(): array
    {
        return array_map(fn (ValidationError $error): array => $error->toArray(), $this->errors);
    }
}
