<?php

namespace App\DTOs;

final readonly class InitialStockData
{
    public function __construct(
        public int $productId,
        public int $userId,
        public int $qty,
        public float $unitCost,
        public ?string $expiredDate,
        public ?string $batchCode,
        public ?string $receivedAt,
        public string $notes,
    ) {}
}
