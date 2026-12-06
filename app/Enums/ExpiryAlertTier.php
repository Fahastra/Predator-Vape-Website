<?php

namespace App\Enums;

enum ExpiryAlertTier: string
{
    case None = 'none';
    case SixMonths = '6_months';
    case ThreeMonths = '3_months';
    case OneMonth = '1_month';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Aman (> 6 Bulan)',
            self::SixMonths => 'Peringatan 6 Bulan (91–180 Hari)',
            self::ThreeMonths => 'Peringatan 3 Bulan (31–90 Hari)',
            self::OneMonth => 'Kritis 1 Bulan (1–30 Hari)',
            self::Expired => 'Sudah Kedaluwarsa',
        };
    }

    public function severityRank(): int
    {
        return match ($this) {
            self::None => 0,
            self::SixMonths => 1,
            self::ThreeMonths => 2,
            self::OneMonth => 3,
            self::Expired => 4,
        };
    }
}
