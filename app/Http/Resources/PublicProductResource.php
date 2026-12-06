<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * STRICT DATA MASKING RESOURCE untuk Katalog Pelanggan / Publik.
 * Tidak pernah mengekspos buy_price, unit_cost, batch_code, expired_date, supplier, maupun stok expired.
 */
class PublicProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $sellableStock = (int) ($this->sellable_stock ?? 0);
        $threshold = (int) $this->min_stock_threshold;

        $stockStatus = match (true) {
            $sellableStock <= 0 => 'out_of_stock',
            $sellableStock <= $threshold => 'low_stock',
            default => 'available',
        };

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'product_type' => $this->product_type,
            'variant' => $this->variant,
            'sell_price' => (float) $this->sell_price,
            'sellable_stock' => $sellableStock,
            'stock_status' => $stockStatus,
            'notes' => $this->notes,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'brand' => $this->whenLoaded('brand', fn () => [
                'id' => $this->brand->id,
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
            ]),
        ];
    }
}
