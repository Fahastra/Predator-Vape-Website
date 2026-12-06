<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Paid (Lunas)',
        };
    }
}
