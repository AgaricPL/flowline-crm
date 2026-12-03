<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InteractionType: string implements HasLabel
{
    case Email = 'email';
    case Phone = 'phone';
    case Sms = 'sms';
    case Meeting = 'meeting';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Phone => 'Phone',
            self::Sms => 'SMS',
            self::Meeting => 'Meeting',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
