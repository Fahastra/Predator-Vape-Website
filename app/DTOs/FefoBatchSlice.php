<?php

namespace App\DTOs;

final readonly class FefoBatchSlice
{
    public function __construct(
        public int $batchId,
        public string $batchCode,
        public ?string $expiredDate,
        public ?string $expiredDateFormatted,
        public int $qtyDeducted,
        public float $unitCost,
        public float $cogsSubtotal,
        public int $qtyBefore,
        public int $qtyAfter,
    ) {}

    /** @return array<string, mixed> */
    public function toPreviewArray(): array
    {
        return [
            'batch_id' => $this->batchId,
            'batch_code' => $this->batchCode,
            'expired_date' => $this->expiredDate,
            'expired_date_formatted' => $this->expiredDateFormatted,
            'qty_deducted' => $this->qtyDeducted,
            'qty_remaining_before' => $this->qtyBefore,
            'qty_remaining_after' => $this->qtyAfter,
        ];
    }
}
