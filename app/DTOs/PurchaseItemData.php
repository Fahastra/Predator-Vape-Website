<?php

namespace App\DTOs;

final readonly class PurchaseItemData
{
    public function __construct(
        public int $productId,
        public int $qty,
        public float $unitCost,
        public ?string $expiredDate = null,
        public ?string $batchCode = null,
    ) {}
}
