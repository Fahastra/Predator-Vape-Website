<?php

namespace App\Exceptions;

class InsufficientSellableStockException extends DomainRuleException
{
    public function __construct(
        public readonly string $productName,
        public readonly int $requestedQty,
        public readonly int $availableQty,
    ) {
        parent::__construct(
            "Stok layak jual untuk {$productName} tidak mencukupi (diminta {$requestedQty} pcs, tersedia {$availableQty} pcs).",
        );
    }
}
