<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ExpiryRecord;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class InventoryReportController extends Controller
{
    public function index(Request $request)
    {
        $reportCategory = $request->query('report', 'expiry');
        $filters = [
            'report' => $reportCategory,
            'type' => $request->query('type', 'all'),
            'category_id' => $request->query('category_id'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];

        $cacheKey = 'inventory_report:' . ExpiryRecord::reportCacheVersion() . ':' . md5(json_encode($filters));

        $error = null;

        try {
            $records = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($reportCategory, $filters) {
                return $this->fetchWithRetry(fn () => $reportCategory === 'expiry'
                    ? $this->fetchExpiryRecords($filters)
                    : $this->fetchStockRecords($reportCategory, $filters['category_id']));
            });

            $categories = Category::select('category_id', 'category_name')->orderBy('category_name')->get();
            $stats = $reportCategory === 'expiry' ? ExpiryRecord::statusCounts() : Product::stockStatusCounts();
        } catch (QueryException $e) {
            $records = collect();
            $categories = collect();
            $stats = ['Normal' => 0, 'Expiring Soon' => 0, 'Expired' => 0, 'In Stock' => 0, 'Low Stock' => 0, 'Out of Stock' => 0, 'Total' => 0];
            $error = 'Report cannot be generated. Please try again later.';
        }

        return view('expiry_inventory_reporting.inventoryreports', [
            'reportCategory' => $reportCategory,
            'records' => $records,
            'categories' => $categories,
            'stats' => $stats,
            'filters' => $filters,
            'error' => $error,
            'generated' => $request->has('report'),
        ]);
    }

    /** Retry a read-only query a limited number of times before giving up. */
    private function fetchWithRetry(callable $query, int $retries = 2)
    {
        $attempt = 0;

        while (true) {
            try {
                return $query();
            } catch (QueryException $e) {
                $attempt++;

                if ($attempt > $retries) {
                    throw $e;
                }

                usleep(200000);
            }
        }
    }

    private function fetchExpiryRecords(array $filters)
    {
        $query = ExpiryRecord::select(['expiry_id', 'movement_id', 'expiry_date'])
            ->withQuantity()
            ->with([
                'movement:movement_id,product_id,batch_number',
                'movement.product:product_id,category_id,product_name',
                'movement.product.category:category_id,category_name',
            ]);

        if ($filters['category_id']) {
            $query->whereHas('movement.product', fn ($p) => $p->where('category_id', $filters['category_id']));
        }

        if ($filters['date_from']) {
            $query->whereDate('expiry_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to']) {
            $query->whereDate('expiry_date', '<=', $filters['date_to']);
        }

        $records = $query->orderBy('expiry_date')->get();

        if ($filters['type'] !== 'all') {
            $records = $records->filter(fn ($r) => $r->status === $filters['type'])->values();
        }

        return $records;
    }

    private function fetchStockRecords(string $reportCategory, ?string $categoryId)
    {
        $query = Product::select(['product_id', 'category_id', 'product_name', 'minimum_stock_level'])
            ->with(['category:category_id,category_name'])
            ->withStockQuantity();

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $products = $query->orderBy('product_name')->get();

        if ($reportCategory === 'low_stock') {
            $products = $products->filter(fn ($p) => ($p->current_quantity ?? 0) <= $p->minimum_stock_level)->values();
        }

        return $products;
    }
}
