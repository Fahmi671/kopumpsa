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

/** Functional Suitability (Functional Correctness): TC-01 to TC-09 of section 5.1.1. */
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

    public function test_stock_in_with_a_new_batch_creates_the_batch_for_expiry_monitoring(): void
    {
        $product = Product::where('product_name', 'Gardenia O.C White')->first();
        $before = $this->product('Gardenia O.C White')['qty'];

        $this->postJson('/stock-movements', [
            'product_id' => $product->product_id,
            'batch_number' => 'GDN-NEW',
            'expiry_date' => now()->addDays(5)->toDateString(),
            'movement_type' => 'Stock In',
            'quantity' => 6,
            'movement_date' => now()->toDateString(),
        ])->assertOk();

        $batch = ExpiryRecord::where('product_id', $product->product_id)->where('batch_number', 'GDN-NEW')->first();
        $this->assertNotNull($batch);
        $this->assertSame(6, $batch->quantity);
        $this->assertSame($before + 6, $this->product('Gardenia O.C White')['qty']);
        $this->get('/expiry-records')->assertOk()->assertSee('GDN-NEW');
    }

    public function test_stock_in_with_an_existing_batch_adds_to_that_batch(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');
        $before = $batch->quantity;

        $this->postJson('/stock-movements', [
            'product_id' => $batch->product_id,
            'batch_number' => $batch->batch_number,
            'expiry_date' => $batch->expiry_date->toDateString(),
            'movement_type' => 'Stock In',
            'quantity' => 4,
            'movement_date' => now()->toDateString(),
        ])->assertOk();

        $this->assertSame($before + 4, $batch->fresh()->quantity);
    }

    public function test_stock_in_with_an_existing_batch_and_another_expiry_date_is_rejected(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');
        $before = $batch->quantity;

        $this->postJson('/stock-movements', [
            'product_id' => $batch->product_id,
            'batch_number' => $batch->batch_number,
            'expiry_date' => $batch->expiry_date->copy()->addDays(10)->toDateString(),
            'movement_type' => 'Stock In',
            'quantity' => 4,
            'movement_date' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['expiry_date']]);

        $this->assertSame($before, $batch->fresh()->quantity);
    }

    public function test_delete_a_wrong_movement_removes_its_effect_and_keeps_the_audit(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');
        $before = $batch->fresh()->quantity;
        $this->move($batch, 'Stock Out', 2)->assertOk();
        $movement = StockMovement::where('expiry_id', $batch->expiry_id)->orderByDesc('movement_id')->first();

        $this->deleteJson('/stock-movements/'.$movement->movement_id)->assertOk()->assertJsonPath('message', 'Stock movement deleted');

        $this->assertNull(StockMovement::find($movement->movement_id));
        $this->assertSame($before, $batch->fresh()->quantity);
        $audit = StockMovementAudit::where('action', 'deleted')->latest('audit_id')->first();
        $this->assertSame(2, $audit->old_values['quantity']);
    }

    public function test_delete_that_makes_stock_negative_is_rejected(): void
    {
        $batch = $this->batchOf('Strawberry Roll');
        $this->move($batch, 'Stock In', 20)->assertOk();
        $this->move($batch, 'Stock Out', 17)->assertOk();
        $stockIn = StockMovement::where('expiry_id', $batch->expiry_id)->where('movement_type', 'Stock In')->first();

        $this->deleteJson('/stock-movements/'.$stockIn->movement_id)
            ->assertStatus(422)
            ->assertJsonPath('errors.quantity.0', 'This change would make the stock of Strawberry Roll negative');

        $this->assertNotNull($stockIn->fresh());
        $this->assertSame(3, $batch->fresh()->quantity);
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
