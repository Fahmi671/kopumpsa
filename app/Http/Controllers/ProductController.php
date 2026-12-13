<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        // Filtered in the query, so the filters cover every page and not only the ten shown.
        $products = Product::with('category')
            ->when($request->query('search'), fn ($q, $search) => $q->where('product_name', 'like', "%{$search}%"))
            ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->filled('status'), fn ($q) => $q->where('is_available', $request->query('status')))
            ->latest('product_id')
            ->paginate(10)
            ->withQueryString();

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