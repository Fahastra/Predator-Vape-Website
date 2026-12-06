<?php

namespace App\Enums;

enum MovementType: string
{
    case PurchaseIn = 'purchase_in';
    case SaleOut = 'sale_out';
    case SaleVoidIn = 'sale_void_in';
    case PurchaseVoidOut = 'purchase_void_out';
    case AdjustmentIn = 'adjustment_in';
    case AdjustmentOut = 'adjustment_out';
    case ExpiredWriteOff = 'expired_write_off';

    public function label(): string
    {
        return match ($this) {
            self::PurchaseIn => 'Pembelian Masuk',
            self::SaleOut => 'Penjualan Keluar (FEFO)',
            self::SaleVoidIn => 'Pengembalian Void Penjualan',
            self::PurchaseVoidOut => 'Pembatalan Void Pembelian',
            self::AdjustmentIn => 'Penyesuaian Tambah',
            self::AdjustmentOut => 'Penyesuaian Kurang',
            self::ExpiredWriteOff => 'Pemusnahan Kedaluwarsa',
        };
    }
}
