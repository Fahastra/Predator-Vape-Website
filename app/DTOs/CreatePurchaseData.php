<?php

namespace App\DTOs;

final readonly class CreatePurchaseData
{
    /**
     * @param  array<int, PurchaseItemData>  $items
     */
    public function __construct(
        public int $supplierId,
        public int $userId,
        public string $purchaseDate,
        public ?string $supplierInvoiceRef,
        public ?string $notes,
        public array $items,
    ) {}
}
