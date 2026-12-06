<?php

namespace App\DTOs;

final readonly class FefoAllocationResult
{
    /**
     * @param  array<int, FefoBatchSlice>  $slices
     */
    public function __construct(
        public int $productId,
        public string $productName,
        public bool $hasExpiry,
        public int $requestedQty,
        public int $allocatedQty,
        public int $availableStock,
        public bool $sufficient,
        public float $totalCogs,
        public array $slices,
    ) {}

    /** @return array<string, mixed> */
    public function toPreviewArray(): array
    {
        return [
            'product_id' => $this->productId,
            'product_name' => $this->productName,
            'has_expiry' => $this->hasExpiry,
            'method' => $this->hasExpiry ? 'FEFO' : 'FIFO',
            'requested_qty' => $this->requestedQty,
            'allocated_qty' => $this->allocatedQty,
            'available_stock' => $this->availableStock,
            'sufficient' => $this->sufficient,
            'is_multi_batch' => count($this->slices) > 1,
            'slices' => array_map(fn (FefoBatchSlice $slice) => $slice->toPreviewArray(), $this->slices),
        ];
    }
}
