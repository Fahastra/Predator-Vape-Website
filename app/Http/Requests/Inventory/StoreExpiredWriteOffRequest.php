<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpiredWriteOffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('adjustments.create');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_batch_id' => ['required', 'integer', 'exists:product_batches,id'],
            'notes' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
