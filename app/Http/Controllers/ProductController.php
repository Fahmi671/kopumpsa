<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')
            ->latest('product_id')
            ->paginate(10);

        $categories = Category::orderBy('category_name')->get();

        return view('product_management.manageproducts', compact(
            'products',
            'categories'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_name' => 'required|string|max:255',
            'product_code' => 'required|string|max:255|unique:products,product_code',
            'category_id' => 'required|exists:categories,category_id',
            'selling_price' => 'required|numeric|min:0',
            'unit' => ['required', Rule::in(Product::UNITS)],
            'description' => 'nullable|string',
            'is_available' => 'required|boolean',
            'minimum_stock_level' => 'required|integer|min:0',
        ]);

        $product = Product::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Product added successfully.',
            'product' => $product
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'product_name' => 'required|string|max:255',
            'product_code' => 'required|string|max:255|unique:products,product_code,' . $product->product_id . ',product_id',
            'category_id' => 'required|exists:categories,category_id',
            'selling_price' => 'required|numeric|min:0',
            'unit' => ['required', Rule::in(Product::UNITS)],
            'description' => 'nullable|string',
            'is_available' => 'required|boolean',
            'minimum_stock_level' => 'required|integer|min:0',
        ]);

        $product->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully.',
            'product' => $product
        ]);
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully.'
        ]);
    }
}