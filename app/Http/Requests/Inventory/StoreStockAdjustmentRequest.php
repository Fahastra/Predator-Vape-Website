<?php

namespace App\Http\Requests\Inventory;

use App\Enums\AdjustmentReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentRequest extends FormRequest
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
            'reason_type' => [
                'required',
                'string',
                Rule::in([
                    AdjustmentReason::OpnameSurplus->value,
                    AdjustmentReason::OpnameDeficit->value,
                    AdjustmentReason::Damaged->value,
                ]),
            ],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'notes' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
