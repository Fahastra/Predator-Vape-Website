<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreInitialStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('adjustments.create');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'expired_date' => ['nullable', 'date'],
            'batch_code' => ['nullable', 'string', 'max:64', 'unique:product_batches,batch_code'],
            'received_at' => ['nullable', 'date'],
            'notes' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $product = Product::query()->find($this->input('product_id'));
                if (! $product || ! $product->has_expiry) {
                    return;
                }

                $expiredDateRaw = $this->input('expired_date');
                if (empty($expiredDateRaw)) {
                    $validator->errors()->add(
                        'expired_date',
                        "Tanggal kedaluwarsa wajib diisi untuk produk {$product->name}.",
                    );

                    return;
                }

                try {
                    $parsed = Carbon::parse($expiredDateRaw, 'Asia/Jakarta')->startOfDay();
                    if ($parsed->lessThanOrEqualTo(Carbon::today('Asia/Jakarta'))) {
                        $validator->errors()->add(
                            'expired_date',
                            'Tanggal kedaluwarsa harus lebih besar dari hari ini.',
                        );
                    }
                } catch (\Throwable) {
                    $validator->errors()->add('expired_date', 'Format tanggal kedaluwarsa tidak valid.');
                }
            },
        ];
    }
}
