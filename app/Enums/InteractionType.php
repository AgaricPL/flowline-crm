<?php

namespace App\Enums;

enum InteractionType: string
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
}
