<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class VoidPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('purchases.void');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'void_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
