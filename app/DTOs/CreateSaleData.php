<?php

namespace App\DTOs;

final readonly class CreateSaleData
{
    /**
     * @param  array<int, SaleItemData>  $items
     */
    public function __construct(
        public ?int $customerId,
        public int $userId,
        public float $cashReceived,
        public ?string $notes,
        public array $items,
        public ?string $saleDate = null,
    ) {}
}
