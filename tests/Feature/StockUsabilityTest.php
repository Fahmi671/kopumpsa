<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Usability: TC-01, TC-02, TC-03 and TC-06 of section 5.1.2. TC-04, TC-05 and TC-07 are checked in the browser. */
class StockUsabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StockInventorySeeder::class);
        $this->actingAs(User::where('username', 'staff')->first());
    }

    private function save($quantity)
    {
        return $this->postJson('/stock-movements', [
            'product_id' => Product::where('product_name', 'Gardenia O.C White')->first()->product_id,
            'batch_number' => 'GDN-002',
            'movement_type' => 'Stock In',
            'quantity' => $quantity,
            'movement_date' => now()->toDateString(),
        ]);
    }

    public function test_tc01_empty_quantity_is_not_saved(): void
    {
        $count = StockMovement::count();

        $this->save('')->assertStatus(422)->assertJsonPath('errors.quantity.0', 'Please enter the quantity.');

        $this->assertSame($count, StockMovement::count());
    }

    public function test_tc02_negative_quantity_is_not_saved(): void
    {
        $count = StockMovement::count();

        $this->save(-5)->assertStatus(422)->assertJsonPath('errors.quantity.0', 'Quantity must be more than 0.');

        $this->assertSame($count, StockMovement::count());
    }

    public function test_tc03_decimal_quantity_is_not_saved(): void
    {
        $count = StockMovement::count();

        $this->save(2.5)->assertStatus(422)->assertJsonPath('errors.quantity.0', 'Quantity must be a whole number.');

        $this->assertSame($count, StockMovement::count());
    }

    public function test_tc06_stock_in_without_batch_number_shows_message(): void
    {
        $product = Product::where('product_name', 'Gardenia O.C White')->first();

        $this->postJson('/stock-movements', [
            'product_id' => $product->product_id,
            'movement_type' => 'Stock In',
            'quantity' => 3,
            'movement_date' => now()->toDateString(),
        ])->assertStatus(422)->assertJson(['errors' => [
            'batch_number' => ['Please enter the batch number.'],
        ]]);
    }
}
