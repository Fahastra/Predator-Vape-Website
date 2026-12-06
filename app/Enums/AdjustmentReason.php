<?php

namespace App\Enums;

enum AdjustmentReason: string
{
    case InitialStock = 'initial_stock';
    case OpnameSurplus = 'opname_surplus';
    case OpnameDeficit = 'opname_deficit';
    case Damaged = 'damaged';
    case ExpiredWriteOff = 'expired_write_off';

    public function label(): string
    {
        return match ($this) {
            self::InitialStock => 'Saldo Awal Stok',
            self::OpnameSurplus => 'Stock Opname (Surplus)',
            self::OpnameDeficit => 'Stock Opname (Selisih Kurang)',
            self::Damaged => 'Barang Rusak / Bocor',
            self::ExpiredWriteOff => 'Pemusnahan Barang Kedaluwarsa',
        };
    }

    public function isStockLoss(): bool
    {
        return in_array($this, [
            self::OpnameDeficit,
            self::Damaged,
            self::ExpiredWriteOff,
        ], true);
    }
}
