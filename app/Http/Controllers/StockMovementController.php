<?php

namespace App\Http\Controllers;

use App\Exceptions\StockException;
use App\Http\Requests\StockMovementRequest;
use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;

class StockMovementController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    public function index()
    {
        return view('stock_inventory_management.stockmovements', [
            'movements' => $this->movements(),
            'batches' => $this->batches(),
            'products' => $this->products(),
        ]);
    }

    public function store(StockMovementRequest $request): JsonResponse
    {
        try {
            $this->stock->record($request->user(), $request->validated());
        } catch (StockException $exception) {
            return $this->rejected($exception);
        }

        return $this->done('Stock movement recorded');
    }

    public function update(StockMovementRequest $request, StockMovement $movement): JsonResponse
    {
        try {
            $this->stock->update($request->user(), $movement, $request->validated());
        } catch (StockException $exception) {
            return $this->rejected($exception);
        }

        return $this->done('Stock movement updated');
    }

    public function destroy(\Illuminate\Http\Request $request, StockMovement $movement): JsonResponse
    {
        try {
            $this->stock->delete($request->user(), $movement);
        } catch (StockException $exception) {
            return $this->rejected($exception);
        }

        return $this->done('Stock movement deleted');
    }

    private function rejected(StockException $exception): JsonResponse
    {
        return response()->json([
            'message' => $exception->getMessage(),
            'errors' => [$exception->field => [$exception->getMessage()]],
        ], 422);
    }

    private function done(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'movements' => $this->movements(),
            'batches' => $this->batches(),
            'products' => $this->products(),
        ]);
    }

    private function products()
    {
        return Product::orderBy('product_name')
            ->get(['product_id', 'product_name'])
            ->map(fn (Product $product) => ['product_id' => $product->product_id, 'name' => $product->product_name])
            ->values();
    }

    private function movements()
    {
        return StockMovement::with('expiryRecord.product')
            ->orderByDesc('movement_date')
            ->orderByDesc('movement_id')
            ->get()
            ->map(fn (StockMovement $movement) => [
                'id' => $movement->movement_id,
                'expiry_id' => $movement->expiry_id,
                'date' => $movement->movement_date->format('Y-m-d'),
                'product' => $movement->expiryRecord->product->product_name,
                'batch' => $movement->expiryRecord->batch_number,
                'type' => $movement->movement_type,
                'qty' => (int) $movement->quantity,
                'note' => $movement->note ?? '',
            ])
            ->values();
    }

    private function batches()
    {
        return ExpiryRecord::with('product')
            ->get()
            ->sortBy(fn (ExpiryRecord $batch) => $batch->product->product_name)
            ->map(fn (ExpiryRecord $batch) => [
                'expiry_id' => $batch->expiry_id,
                'label' => $batch->product->product_name.' – '.$batch->batch_number,
                'product' => $batch->product->product_name,
            ])
            ->values();
    }
}
