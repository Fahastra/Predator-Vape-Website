<?php

namespace App\DTOs;

use App\Enums\AdjustmentReason;

final readonly class StockAdjustmentData
{
    public function __construct(
        public int $productBatchId,
        public AdjustmentReason $reasonType,
        public int $qty,
        public int $userId,
        public string $notes,
    ) {}
}
