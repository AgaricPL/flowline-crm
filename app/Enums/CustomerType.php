<?php

namespace App\Enums;

enum CustomerType: string
{
    case Business = 'business';
    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::Business => 'Business',
            self::Individual => 'Individual',
        };
    }
}
