<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CustomerType: string implements HasLabel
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

    public function getLabel(): string
    {
        return $this->label();
    }
}
