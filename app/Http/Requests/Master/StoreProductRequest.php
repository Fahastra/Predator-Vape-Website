<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('products.manage');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:64', 'unique:products,barcode'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:180'],
            'product_type' => ['nullable', 'string', 'max:80'],
            'variant' => ['nullable', 'string', 'max:120'],
            'has_expiry' => ['required', 'boolean'],
            'buy_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'sell_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'min_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
