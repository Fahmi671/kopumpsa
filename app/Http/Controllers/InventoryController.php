<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;

class InventoryController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    public function index()
    {
        return view('stock_inventory_management.manageinventory', [
            'products' => $this->products(),
            'categories' => Category::orderBy('category_name')->get(['category_id', 'category_name']),
            'units' => Product::UNITS,
        ]);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $this->stock->createProduct($request->user(), $request->validated());

        return $this->done('Product added');
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $this->stock->updateProduct($product, $request->validated());

        return $this->done('Product updated');
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->stock->deleteProduct($product);

        return $this->done('Record deleted');
    }

    private function done(string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'products' => $this->products()]);
    }

    private function products()
    {
        return Product::with('category')
            ->withSum('expiryRecords', 'quantity')
            ->orderBy('product_name')
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->product_id,
                'name' => $product->product_name,
                'category_id' => $product->category_id,
                'category' => $product->category?->category_name,
                'unit' => $product->unit,
                'qty' => $product->stock_quantity,
                'min' => (int) $product->minimum_stock_level,
                'status' => $product->stock_status,
            ])
            ->values();
    }
}
