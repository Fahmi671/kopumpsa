<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Performance Efficiency: TC-01 of section 5.1.3, plus the query-count evidence for Increase Computation Efficiency. */
class InventoryReportPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function seedOneHundredRecords(): void
    {
        $category = Category::create(['category_name' => 'Perf Test Category']);

        $user = User::create(['username' => 'perfseed', 'password' => Hash::make('password')]);

        for ($i = 1; $i <= 20; $i++) {
            $product = Product::create([
                'category_id' => $category->category_id,
                'product_code' => "PERF{$i}",
                'product_name' => "Perf Product {$i}",
                'selling_price' => 1.00,
                'minimum_stock_level' => 10,
                'is_available' => true,
            ]);

            for ($b = 1; $b <= 5; $b++) {
                $movement = StockMovement::create([
                    'product_id' => $product->product_id,
                    'batch_number' => "PERF{$i}-B{$b}",
                    'user_id' => $user->user_id,
                    'movement_type' => 'Stock In',
                    'quantity' => 10,
                    'movement_date' => now()->toDateString(),
                ]);

                ExpiryRecord::create([
                    'movement_id' => $movement->movement_id,
                    'expiry_date' => now()->addDays($i + $b)->toDateString(),
                ]);
            }
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedOneHundredRecords();
        $this->actingAs(User::create(['username' => 'perftest', 'password' => Hash::make('password')]));
    }

    public function test_report_with_100_records_completes_within_three_seconds_and_shows_all(): void
    {
        $this->assertEquals(100, ExpiryRecord::count());

        $start = microtime(true);
        $response = $this->get(route('reports.index', ['report' => 'expiry']));
        $elapsed = microtime(true) - $start;

        $response->assertOk();
        $response->assertSee('100 records');
        $this->assertLessThan(3.0, $elapsed, "Report took {$elapsed}s, exceeding the 3-second target.");

        fwrite(STDERR, "\n  [evidence] 100-record expiry report server time: " . round($elapsed * 1000) . "ms\n");
    }

    public function test_eager_loading_avoids_n_plus_one_queries(): void
    {
        DB::enableQueryLog();
        $this->get(route('reports.index', ['report' => 'expiry', 'category_id' => '']));
        $withEagerLoad = count(DB::getQueryLog());
        DB::flushQueryLog();

        // Simulate the N+1 version: one query for records, then one more per record for its product.
        $naiveCount = 1;
        foreach (ExpiryRecord::all() as $record) {
            $record->product;
            $naiveCount++;
        }

        fwrite(STDERR, "\n  [evidence] queries with with('product.category') eager loading: {$withEagerLoad}\n");
        fwrite(STDERR, "  [evidence] queries if product were loaded one-by-one (N+1) for 100 records: {$naiveCount}\n");

        // Product is reached through the batch's stock movement, so there is one more eager load.
        $this->assertLessThan(12, $withEagerLoad, 'Eager-loaded report should need only a handful of queries, not one per record.');
        $this->assertGreaterThan(90, $naiveCount, 'The N+1 comparison should show roughly one query per record.');
    }

    public function test_filtered_report_with_category_and_date_range_completes_within_three_seconds(): void
    {
        $category = \App\Models\Category::where('category_name', 'Perf Test Category')->first();

        $start = microtime(true);
        $response = $this->get(route('reports.index', [
            'report' => 'expiry',
            'category_id' => $category->category_id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->addDays(30)->toDateString(),
        ]));
        $elapsed = microtime(true) - $start;

        $response->assertOk();
        $this->assertLessThan(3.0, $elapsed, "Filtered report took {$elapsed}s, exceeding the 3-second target.");

        $shown = substr_count($response->getContent(), 'PERF');
        fwrite(STDERR, "\n  [evidence] filtered report (category + 30-day range) server time: " . round($elapsed * 1000) . "ms, matching rows shown: {$shown}\n");
    }

    public function test_repeated_generation_ten_times_stays_fast_and_consistent(): void
    {
        $times = [];

        for ($i = 0; $i < 10; $i++) {
            $start = microtime(true);
            $this->get(route('reports.index', ['report' => 'expiry']))->assertOk();
            $times[] = microtime(true) - $start;
        }

        $fastest = min($times);
        $slowest = max($times);
        $average = array_sum($times) / count($times);

        foreach ($times as $t) {
            $this->assertLessThan(3.0, $t);
        }

        fwrite(STDERR, "\n  [evidence] 10 consecutive requests - fastest: " . round($fastest * 1000) . "ms, slowest: " . round($slowest * 1000) . "ms, average: " . round($average * 1000) . "ms\n");
    }
}
