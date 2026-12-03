<?php

namespace App\Rules;

use App\Enums\InteractionType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class InteractionMeta implements ValidationRule
{
    public function __construct(private readonly mixed $type) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $type = $this->type instanceof InteractionType ? $this->type->value : $this->type;
        $meta = is_array($value) ? $value : [];

        $required = match ($type) {
            InteractionType::Email->value => ['from', 'to', 'subject'],
            InteractionType::Phone->value => ['number'],
            InteractionType::Sms->value => ['number', 'body'],
            InteractionType::Meeting->value => ['location'],
            default => [],
        };

        foreach ($required as $key) {
            if (! filled($meta[$key] ?? null)) {
                $fail("The {$key} detail is required.");
            }
        }
    }
}
