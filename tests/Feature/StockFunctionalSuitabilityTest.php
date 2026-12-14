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

    private const BATCHES = [
        'Gardenia O.C White' => 'GDN-002',
        '100 Plus 500ml Active' => 'MRS-001',
        'Strawberry Roll' => 'DLY-001',
        'Wonda Coffee Original' => 'SKM-005',
    ];

    private function batchOf(string $productName): array
    {
        return [
            'product_id' => Product::where('product_name', $productName)->firstOrFail()->product_id,
            'batch_number' => self::BATCHES[$productName],
        ];
    }

    private function quantity(array $batch): int
    {
        return StockMovement::batchQuantity($batch['product_id'], $batch['batch_number']);
    }

    private function movementsOf(array $batch)
    {
        return StockMovement::where($batch);
    }

    private function move(array $batch, string $type, int $quantity)
    {
        return $this->postJson('/stock-movements', $batch + [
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

        $this->assertSame(7, $this->quantity($batch));
    }

    public function test_tc02_stock_out_one_above_available_is_rejected(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');

        $this->move($batch, 'Stock Out', 8)
            ->assertStatus(422)
            ->assertJsonPath('errors.quantity.0', 'Insufficient stock for this stock-out');

        $this->assertSame(7, $this->quantity($batch));
    }

    public function test_tc03_stock_out_equal_to_available_gives_out_of_stock(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');

        $this->move($batch, 'Stock Out', 7)->assertOk();

        $this->assertSame(0, $this->quantity($batch));
        $this->assertSame('Out of Stock', $this->product('Gardenia O.C White')['status']);
    }

    public function test_tc04_stock_out_one_below_available_gives_low_stock(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');

        $this->move($batch, 'Stock Out', 6)->assertOk();

        $this->assertSame(1, $this->quantity($batch));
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
        $before = $this->quantity($batch);
        $movement = $this->movementsOf($batch)->orderByDesc('movement_id')->first();

        $this->putJson('/stock-movements/'.$movement->movement_id, [
            'movement_type' => 'Stock In',
            'quantity' => 15,
            'movement_date' => now()->toDateString(),
            'note' => 'corrected',
        ])->assertOk();

        $this->assertSame($before - 5, $this->quantity($batch));
        $this->assertSame(1, StockMovementAudit::where('movement_id', $movement->movement_id)->where('action', 'edited')->count());
    }

    public function test_tc09_edit_that_makes_stock_negative_is_rejected(): void
    {
        $batch = $this->batchOf('Strawberry Roll');
        $this->move($batch, 'Stock In', 20)->assertOk();
        $this->move($batch, 'Stock Out', 17)->assertOk();
        $stockIn = $this->movementsOf($batch)->where('movement_type', 'Stock In')->first();

        $this->putJson('/stock-movements/'.$stockIn->movement_id, [
            'movement_type' => 'Stock In',
            'quantity' => 15,
            'movement_date' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonPath('errors.quantity.0', 'This change would make the stock of Strawberry Roll negative');

        $this->assertSame(3, $this->quantity($batch));
        $this->assertSame(20, $stockIn->fresh()->quantity);
    }

    public function test_tc10_stock_in_with_a_new_batch_number_adds_stock_and_shows_in_expiry_page(): void
    {
        $batch = ['batch_number' => 'GDN-NEW'] + $this->batchOf('Gardenia O.C White');
        $before = $this->product('Gardenia O.C White')['qty'];

        $this->move($batch, 'Stock In', 6)->assertOk();

        $this->assertSame(6, $this->quantity($batch));
        $this->assertSame($before + 6, $this->product('Gardenia O.C White')['qty']);
        $this->assertSame(0, ExpiryRecord::count());
        $this->get('/expiry-records')->assertOk()->assertSee('GDN-NEW');
    }

    public function test_stock_in_with_an_existing_batch_adds_to_that_batch(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');
        $before = $this->quantity($batch);

        $this->move($batch, 'Stock In', 4)->assertOk();

        $this->assertSame($before + 4, $this->quantity($batch));
    }

    public function test_tc11_delete_a_wrong_movement_removes_its_effect_and_keeps_the_audit(): void
    {
        $batch = $this->batchOf('Gardenia O.C White');
        $before = $this->quantity($batch);
        $this->move($batch, 'Stock Out', 2)->assertOk();
        $movement = $this->movementsOf($batch)->orderByDesc('movement_id')->first();

        $this->deleteJson('/stock-movements/'.$movement->movement_id)->assertOk()->assertJsonPath('message', 'Stock movement deleted');

        $this->assertNull(StockMovement::find($movement->movement_id));
        $this->assertSame($before, $this->quantity($batch));
        $audit = StockMovementAudit::where('action', 'deleted')->latest('audit_id')->first();
        $this->assertSame(2, $audit->old_values['quantity']);
    }

    public function test_tc12_delete_that_makes_stock_negative_is_rejected(): void
    {
        $batch = $this->batchOf('Strawberry Roll');
        $this->move($batch, 'Stock In', 20)->assertOk();
        $this->move($batch, 'Stock Out', 17)->assertOk();
        $stockIn = $this->movementsOf($batch)->where('movement_type', 'Stock In')->first();

        $this->deleteJson('/stock-movements/'.$stockIn->movement_id)
            ->assertStatus(422)
            ->assertJsonPath('errors.quantity.0', 'This change would make the stock of Strawberry Roll negative');

        $this->assertNotNull($stockIn->fresh());
        $this->assertSame(3, $this->quantity($batch));
    }

    /** Quality metric 3: quantity = total Stock In - total Stock Out, and never below 0. */
    public function test_every_quantity_equals_stock_in_minus_stock_out_and_is_never_negative(): void
    {
        $this->move($this->batchOf('Gardenia O.C White'), 'Stock Out', 3)->assertOk();
        $this->move($this->batchOf('Wonda Coffee Original'), 'Stock In', 9)->assertOk();

        foreach (StockMovement::batches()->get() as $batch) {
            $movements = StockMovement::where('product_id', $batch->product_id)->where('batch_number', $batch->batch_number);
            $in = (clone $movements)->where('movement_type', 'Stock In')->sum('quantity');
            $out = (clone $movements)->where('movement_type', 'Stock Out')->sum('quantity');

            $this->assertSame((int) ($in - $out), (int) $batch->quantity);
            $this->assertGreaterThanOrEqual(0, (int) $batch->quantity);
        }
    }
}
