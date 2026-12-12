<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validation Logic for adding and editing a product. */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_name' => ['bail', 'required', 'string', 'max:100'],
            'category_id' => ['bail', 'required', 'integer', 'exists:categories,category_id'],
            'minimum_stock_level' => ['bail', 'required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_name.required' => 'Please enter the product name.',
            'product_name.max' => 'Product name must not be longer than 100 characters.',
            'category_id.required' => 'Please select a category.',
            'category_id.exists' => 'Please select a category.',
            'minimum_stock_level.required' => 'Please enter the minimum stock level.',
            'minimum_stock_level.integer' => 'Minimum stock level must be a whole number.',
            'minimum_stock_level.min' => 'Minimum stock level cannot be less than 0.',
        ];
    }
}
