<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validation Logic for recording and editing a stock movement. */
class StockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'expiry_id' => ['bail', 'required', 'integer', 'exists:expiry_records,expiry_id'],
            'movement_type' => ['bail', 'required', 'in:Stock In,Stock Out'],
            'quantity' => ['bail', 'required', 'integer', 'min:1'],
            'movement_date' => ['bail', 'required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'expiry_id.required' => 'Please select a product.',
            'expiry_id.integer' => 'Please select a product.',
            'expiry_id.exists' => 'Please select a product.',
            'movement_type.required' => 'Please select the movement type.',
            'movement_type.in' => 'Please select the movement type.',
            'quantity.required' => 'Please enter the quantity.',
            'quantity.integer' => 'Quantity must be a whole number.',
            'quantity.min' => 'Quantity must be more than 0.',
            'movement_date.required' => 'Please enter the date.',
            'movement_date.date' => 'Please enter a valid date.',
            'note.max' => 'Note must not be longer than 255 characters.',
        ];
    }
}
