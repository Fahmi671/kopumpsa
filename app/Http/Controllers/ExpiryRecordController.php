<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ExpiryRecord;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ExpiryRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = ExpiryRecord::with('product.category');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($p) => $p->where('product_name', 'like', "%{$search}%"));
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->whereHas('product', fn ($p) => $p->where('category_id', $categoryId));
        }

        $records = $query->orderBy('expiry_date')->get();

        if ($status = $request->query('status')) {
            $records = $records->filter(fn ($record) => $record->status === $status)->values();
        }

        return view('expiry_inventory_reporting.manageexpiryrecords', [
            'records' => $records,
            'categories' => Category::orderBy('category_name')->get(),
            'products' => Product::orderBy('product_name')->get(['product_id', 'product_name']),
            'stats' => ExpiryRecord::statusCounts(),
            'filters' => $request->only(['search', 'category_id', 'status']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        DB::transaction(fn () => ExpiryRecord::create($data));
        ExpiryRecord::bumpReportCacheVersion();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Expiry record added.'], 201);
        }

        return redirect()->route('expiry.index')->with('status', 'Expiry record added.');
    }

    public function update(Request $request, ExpiryRecord $expiry_record)
    {
        $data = $this->validateData($request, $expiry_record);

        DB::transaction(fn () => $expiry_record->update($data));
        ExpiryRecord::bumpReportCacheVersion();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Expiry record updated.']);
        }

        return redirect()->route('expiry.index')->with('status', 'Expiry record updated.');
    }

    public function destroy(Request $request, ExpiryRecord $expiry_record)
    {
        DB::transaction(fn () => $expiry_record->delete());
        ExpiryRecord::bumpReportCacheVersion();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Expiry record deleted.']);
        }

        return redirect()->route('expiry.index')->with('status', 'Expiry record deleted.');
    }

    private function validateData(Request $request, ?ExpiryRecord $record = null): array
    {
        return $request->validate([
            'product_id' => ['required', 'exists:products,product_id'],
            'batch_number' => [
                'required', 'string', 'max:255',
                Rule::unique('expiry_records', 'batch_number')
                    ->where('product_id', $request->input('product_id'))
                    ->ignore($record?->expiry_id, 'expiry_id'),
            ],
            'quantity' => ['required', 'integer', 'min:0'],
            'expiry_date' => ['required', 'date'],
        ]);
    }
}
