<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation Logic for adding and editing a product. */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'product_name' => ['bail', 'required', 'string', 'max:100'],
            'category_id' => ['bail', 'required', 'integer', 'exists:categories,category_id'],
            'unit' => ['bail', 'required', Rule::in(Product::UNITS)],
            'minimum_stock_level' => ['bail', 'required', 'integer', 'min:0'],
        ];

        // The quantity is only typed when the product is created. After that it changes by stock movements only.
        if ($this->isMethod('POST')) {
            $rules['quantity'] = ['bail', 'required', 'integer', 'min:0'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'product_name.required' => 'Please enter the product name.',
            'product_name.max' => 'Product name must not be longer than 100 characters.',
            'category_id.required' => 'Please select a category.',
            'category_id.exists' => 'Please select a category.',
            'unit.required' => 'Please select a unit.',
            'unit.in' => 'Please select a unit.',
            'minimum_stock_level.required' => 'Please enter the minimum stock level.',
            'minimum_stock_level.integer' => 'Minimum stock level must be a whole number.',
            'minimum_stock_level.min' => 'Minimum stock level cannot be less than 0.',
            'quantity.required' => 'Please enter the quantity.',
            'quantity.integer' => 'Quantity must be a whole number.',
            'quantity.min' => 'Quantity cannot be less than 0.',
        ];
    }
}
