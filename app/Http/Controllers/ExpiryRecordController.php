<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpiryRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = ExpiryRecord::withQuantity()->with('movement.product.category');

        if ($search = $request->query('search')) {
            $query->whereHas('movement', function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($p) => $p->where('product_name', 'like', "%{$search}%"));
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->whereHas('movement.product', fn ($p) => $p->where('category_id', $categoryId));
        }

        $records = $query->orderBy('expiry_date')->get();

        if ($status = $request->query('status')) {
            $records = $records->filter(fn ($record) => $record->status === $status)->values();
        }

        return view('expiry_inventory_reporting.manageexpiryrecords', [
            'records' => $records,
            'categories' => Category::orderBy('category_name')->get(),
            'batches' => $this->batchesWithoutRecord()
                ->map(fn (StockMovement $batch) => [
                    'product_id' => $batch->product_id,
                    'product' => $batch->product->product_name,
                    'batch_number' => $batch->batch_number,
                    'quantity' => (int) $batch->quantity,
                ])
                ->values(),
            'stats' => ExpiryRecord::statusCounts(),
            'filters' => $request->only(['search', 'category_id', 'status']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,product_id'],
            'batch_number' => ['required', 'string', 'max:255'],
            'expiry_date' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($data) {
            Product::lockForUpdate()->findOrFail($data['product_id']);

            $batch = $this->batchesWithoutRecord()->first(fn (StockMovement $batch) => $batch->product_id == $data['product_id']
                && strcasecmp($batch->batch_number, $data['batch_number']) === 0);

            if (! $batch) {
                throw ValidationException::withMessages([
                    'batch_number' => 'Choose a batch that has stock from a Stock In and no expiry record yet.',
                ]);
            }

            ExpiryRecord::create(['movement_id' => $batch->stock_in_id, 'expiry_date' => $data['expiry_date']]);
        });
        ExpiryRecord::bumpReportCacheVersion();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Expiry record added.'], 201);
        }

        return redirect()->route('expiry.index')->with('status', 'Expiry record added.');
    }

    /** Only the date can be changed; product, batch and quantity belong to Stock Movements. */
    public function update(Request $request, ExpiryRecord $expiry_record)
    {
        $expiry_record->update($request->validate(['expiry_date' => ['required', 'date']]));
        ExpiryRecord::bumpReportCacheVersion();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Expiry record updated.']);
        }

        return redirect()->route('expiry.index')->with('status', 'Expiry record updated.');
    }

    /** Removes the expiry record only. Stock movements are not touched. */
    public function destroy(Request $request, ExpiryRecord $expiry_record)
    {
        $expiry_record->delete();
        ExpiryRecord::bumpReportCacheVersion();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Expiry record deleted.']);
        }

        return redirect()->route('expiry.index')->with('status', 'Expiry record deleted.');
    }

    /** Batches with a Stock In and stock left that have no expiry record yet. */
    private function batchesWithoutRecord()
    {
        $key = fn (StockMovement $movement) => $movement->product_id.'|'.mb_strtolower($movement->batch_number);
        $dated = ExpiryRecord::with('movement')->get()->map(fn (ExpiryRecord $record) => $key($record->movement))->flip();

        return StockMovement::batches()
            ->with('product')
            ->get()
            ->filter(fn (StockMovement $batch) => $batch->stock_in_id && $batch->quantity > 0 && ! $dated->has($key($batch)))
            ->sortBy(fn (StockMovement $batch) => [$batch->product->product_name, $batch->batch_number]);
    }
}
