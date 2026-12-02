<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ContactKind: string implements HasLabel
{
    case Email = 'email';
    case Phone = 'phone';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Phone => 'Phone',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
