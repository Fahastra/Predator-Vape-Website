<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Active = 'active';
    case Depleted = 'depleted';
    case Expired = 'expired';
    case WrittenOff = 'written_off';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Depleted => 'Habis Terjual',
            self::Expired => 'Kedaluwarsa',
            self::WrittenOff => 'Dimusnahkan (Write-Off)',
            self::Voided => 'Dibatalkan (Void)',
        };
    }
}
