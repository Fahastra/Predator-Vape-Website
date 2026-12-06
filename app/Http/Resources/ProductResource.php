<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $sellableStock = (int) ($this->sellable_stock ?? 0);

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'category_id' => $this->category_id,
            'brand_id' => $this->brand_id,
            'name' => $this->name,
            'product_type' => $this->product_type,
            'variant' => $this->variant,
            'has_expiry' => (bool) $this->has_expiry,
            'buy_price' => (float) $this->buy_price,
            'sell_price' => (float) $this->sell_price,
            'min_stock_threshold' => (int) $this->min_stock_threshold,
            'sellable_stock' => $sellableStock,
            'is_low_stock' => $sellableStock <= (int) $this->min_stock_threshold,
            'notes' => $this->notes,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
                'default_has_expiry' => (bool) $this->category->default_has_expiry,
            ]),
            'brand' => $this->whenLoaded('brand', fn () => [
                'id' => $this->brand->id,
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
            ]),
        ];
    }
}
