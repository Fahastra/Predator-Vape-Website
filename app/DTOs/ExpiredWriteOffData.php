<?php

namespace App\DTOs;

final readonly class ExpiredWriteOffData
{
    public function __construct(
        public int $productBatchId,
        public int $userId,
        public string $notes,
    ) {}
}
