<?php

namespace Tests\Feature;

use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockMovementAudit;
use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Functional Suitability (Functional Correctness): TC-01 to TC-10 of section 5.1.1. */
class StockFunctionalSuitabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StockInventorySeeder::class);
        $this->actingAs(User::where('username', 'staff')->first());
    }

    private function batchOf(string $productName): ExpiryRecord
    {
        return Product::where('product_name', $productName)->firstOrFail()->expiryRecords()->firstOrFail();
    }

    private function move(ExpiryRecord $batch, string $type, int $quantity)
    {
        return $this->postJson('/stock-movements', [
            'expiry_id' => $batch->expiry_id,
            'movement_type' => $type,
            'quantity' => $quantity,
            'movement_date' => now()->toDateString(),
            'note' => 'test',
        ]);
    }

    private function product(string $name): array
    {
        return collect($this->getJson('/inventory')->original->getData()['products'])->firstWhere('name', $name);
    }

    public function test_tc01_stock_out_more_than_available_is_rejected(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');

        $this->move($batch, 'Stock Out', 10)
            ->assertStatus(422)
            ->assertJsonPath('errors.quantity.0', 'Insufficient stock for this stock-out');

        $this->assertSame(7, $batch->fresh()->quantity);
    }

    public function test_tc02_stock_out_one_above_available_is_rejected(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');

        $this->move($batch, 'Stock Out', 8)
            ->assertStatus(422)
            ->assertJsonPath('errors.quantity.0', 'Insufficient stock for this stock-out');

        $this->assertSame(7, $batch->fresh()->quantity);
    }

    public function test_tc03_stock_out_equal_to_available_gives_out_of_stock(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');

        $this->move($batch, 'Stock Out', 7)->assertOk();

        $this->assertSame(0, $batch->fresh()->quantity);
        $this->assertSame('Out of Stock', $this->product('Gardenia O.C White')['status']);
    }

    public function test_tc04_stock_out_one_below_available_gives_low_stock(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');

        $this->move($batch, 'Stock Out', 6)->assertOk();

        $this->assertSame(1, $batch->fresh()->quantity);
        $this->assertSame('Low Stock', $this->product('Gardenia O.C White')['status']);
    }

    public function test_tc05_status_changes_to_out_of_stock(): void
    {
        $batch = $this->batchOf('100 Plus 500ml Active');

        $this->move($batch, 'Stock Out', 7)->assertOk();

        $item = $this->product('100 Plus 500ml Active');
        $this->assertSame(0, $item['qty']);
        $this->assertSame('Out of Stock', $item['status']);
    }

    public function test_tc06_stock_equal_to_minimum_level_is_low_stock(): void
    {
        $batch = $this->batchOf('100 Plus 500ml Active');
        $this->move($batch, 'Stock Out', 7)->assertOk();

        $this->move($batch, 'Stock In', 15)->assertOk();

        $item = $this->product('100 Plus 500ml Active');
        $this->assertSame(15, $item['qty']);
        $this->assertSame('Low Stock', $item['status']);
    }

    public function test_tc07_stock_above_minimum_level_is_in_stock(): void
    {
        $batch = $this->batchOf('100 Plus 500ml Active');
        $this->move($batch, 'Stock Out', 7)->assertOk();
        $this->move($batch, 'Stock In', 15)->assertOk();

        $this->move($batch, 'Stock In', 1)->assertOk();

        $item = $this->product('100 Plus 500ml Active');
        $this->assertSame(16, $item['qty']);
        $this->assertSame('In Stock', $item['status']);
    }

    public function test_tc08_edit_a_stock_in_record(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');
        $this->move($batch, 'Stock In', 20)->assertOk();
        $before = $batch->fresh()->quantity;
        $movement = StockMovement::where('expiry_id', $batch->expiry_id)->orderByDesc('movement_id')->first();

        $this->putJson('/stock-movements/'.$movement->movement_id, [
            'expiry_id' => $batch->expiry_id,
            'movement_type' => 'Stock In',
            'quantity' => 15,
            'movement_date' => now()->toDateString(),
            'note' => 'corrected',
        ])->assertOk();

        $this->assertSame($before - 5, $batch->fresh()->quantity);
        $this->assertSame(1, StockMovementAudit::where('movement_id', $movement->movement_id)->where('action', 'edited')->count());
    }

    public function test_tc09_edit_that_makes_stock_negative_is_rejected(): void
    {
        $batch = $this->batchOf('Strawberry Roll');
        $this->move($batch, 'Stock In', 20)->assertOk();
        $this->move($batch, 'Stock Out', 17)->assertOk();
        $stockIn = StockMovement::where('expiry_id', $batch->expiry_id)->where('movement_type', 'Stock In')->first();

        $this->putJson('/stock-movements/'.$stockIn->movement_id, [
            'expiry_id' => $batch->expiry_id,
            'movement_type' => 'Stock In',
            'quantity' => 15,
            'movement_date' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonPath('errors.quantity.0', 'This change would make the stock of Strawberry Roll negative');

        $this->assertSame(3, $batch->fresh()->quantity);
        $this->assertSame(20, $stockIn->fresh()->quantity);
    }

    public function test_tc10_add_a_new_product(): void
    {
        $categoryId = Product::first()->category_id;

        $this->postJson('/inventory', [
            'product_name' => 'Test Product',
            'category_id' => $categoryId,
            'quantity' => 20,
            'unit' => 'unit',
            'minimum_stock_level' => 5,
        ])->assertOk();

        $item = $this->product('Test Product');
        $this->assertSame(20, $item['qty']);
        $this->assertSame('In Stock', $item['status']);
    }

    /** Quality metric 3: quantity = total Stock In - total Stock Out, and never below 0. */
    public function test_every_quantity_equals_stock_in_minus_stock_out_and_is_never_negative(): void
    {
        $this->move($this->batchOf('Gardenia O.C White'), 'Stock Out', 3)->assertOk();
        $this->move($this->batchOf('Wonda Coffee Original'), 'Stock In', 9)->assertOk();

        foreach (ExpiryRecord::all() as $batch) {
            $in = StockMovement::where('expiry_id', $batch->expiry_id)->where('movement_type', 'Stock In')->sum('quantity');
            $out = StockMovement::where('expiry_id', $batch->expiry_id)->where('movement_type', 'Stock Out')->sum('quantity');

            $this->assertSame((int) ($in - $out), $batch->quantity);
            $this->assertGreaterThanOrEqual(0, $batch->quantity);
        }
    }
}
