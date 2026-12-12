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

    /** Stock In for a new record is saved with a batch number, and the batch is created when it is new. */
    private function isStockInWithBatch(): bool
    {
        return $this->isMethod('POST') && $this->input('movement_type') === 'Stock In' && ! $this->filled('expiry_id');
    }

    public function rules(): array
    {
        $rules = [
            'movement_type' => ['bail', 'required', 'in:Stock In,Stock Out'],
            'quantity' => ['bail', 'required', 'integer', 'min:1'],
            'movement_date' => ['bail', 'required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];

        if ($this->isStockInWithBatch()) {
            $rules['product_id'] = ['bail', 'required', 'integer', 'exists:products,product_id'];
            $rules['batch_number'] = ['bail', 'required', 'string', 'max:255'];
            $rules['expiry_date'] = ['bail', 'required', 'date'];
        } else {
            $rules['expiry_id'] = ['bail', 'required', 'integer', 'exists:expiry_records,expiry_id'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'expiry_id.required' => 'Please select a product.',
            'expiry_id.integer' => 'Please select a product.',
            'expiry_id.exists' => 'Please select a product.',
            'product_id.required' => 'Please select a product.',
            'product_id.integer' => 'Please select a product.',
            'product_id.exists' => 'Please select a product.',
            'batch_number.required' => 'Please enter the batch number.',
            'batch_number.max' => 'Batch number must not be longer than 255 characters.',
            'expiry_date.required' => 'Please enter the expiry date.',
            'expiry_date.date' => 'Please enter a valid expiry date.',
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
