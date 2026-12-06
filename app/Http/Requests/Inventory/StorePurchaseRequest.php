<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('purchases.create');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'supplier_invoice_ref' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'confirm_near_expiry' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'items.*.expired_date' => ['nullable', 'date'],
            'items.*.batch_code' => ['nullable', 'string', 'max:64', 'distinct'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $items = $this->input('items', []);
                if (! is_array($items) || count($items) === 0) {
                    return;
                }

                $productIds = array_filter(array_column($items, 'product_id'));
                $products = Product::query()->whereIn('id', $productIds)->get()->keyBy('id');
                $todayWib = Carbon::today('Asia/Jakarta');

                foreach ($items as $index => $item) {
                    $productId = $item['product_id'] ?? null;
                    /** @var Product|null $product */
                    $product = $productId ? $products->get($productId) : null;

                    if (! $product) {
                        continue;
                    }

                    $expiredDateRaw = $item['expired_date'] ?? null;

                    if ($product->has_expiry) {
                        if (empty($expiredDateRaw)) {
                            $validator->errors()->add(
                                "items.{$index}.expired_date",
                                "Tanggal kedaluwarsa wajib diisi untuk produk {$product->name}.",
                            );

                            continue;
                        }

                        try {
                            $parsed = Carbon::parse($expiredDateRaw, 'Asia/Jakarta')->startOfDay();
                            if ($parsed->lessThanOrEqualTo($todayWib)) {
                                $validator->errors()->add(
                                    "items.{$index}.expired_date",
                                    "Tanggal kedaluwarsa {$product->name} harus lebih besar dari hari ini.",
                                );
                            }
                        } catch (\Throwable) {
                            $validator->errors()->add(
                                "items.{$index}.expired_date",
                                'Format tanggal kedaluwarsa tidak valid.',
                            );
                        }
                    }
                }
            },
        ];
    }
}
