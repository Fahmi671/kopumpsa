<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Usability (User Error Protection): TC-01 to TC-08 of section 5.1.2.
 * TC-09 and TC-10 (search and filter) and the Confirm Deletion box are checked in the browser.
 */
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
        $batch = Product::where('product_name', 'Gardenia O.C White')->first()->expiryRecords()->first();

        return $this->postJson('/stock-movements', [
            'expiry_id' => $batch->expiry_id,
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

    public function test_tc03_zero_quantity_is_not_saved(): void
    {
        $count = StockMovement::count();

        $this->save(0)->assertStatus(422)->assertJsonPath('errors.quantity.0', 'Quantity must be more than 0.');

        $this->assertSame($count, StockMovement::count());
    }

    public function test_tc04_decimal_quantity_is_not_saved(): void
    {
        $count = StockMovement::count();

        $this->save(2.5)->assertStatus(422)->assertJsonPath('errors.quantity.0', 'Quantity must be a whole number.');

        $this->assertSame($count, StockMovement::count());
    }

    public function test_tc05_smallest_valid_quantity_is_saved(): void
    {
        $this->save(1)->assertOk()->assertJsonPath('message', 'Stock movement recorded');
    }

    public function test_tc06_to_tc08_delete_removes_the_product(): void
    {
        $eggs = Product::where('product_name', 'Strawberry Roll')->first();

        $this->deleteJson('/inventory/'.$eggs->product_id)->assertOk()->assertJsonPath('message', 'Record deleted');

        $this->assertNull(Product::find($eggs->product_id));
    }

    public function test_stock_in_without_batch_number_and_expiry_date_shows_messages(): void
    {
        $product = Product::where('product_name', 'Gardenia O.C White')->first();

        $this->postJson('/stock-movements', [
            'product_id' => $product->product_id,
            'movement_type' => 'Stock In',
            'quantity' => 3,
            'movement_date' => now()->toDateString(),
        ])->assertStatus(422)->assertJson(['errors' => [
            'batch_number' => ['Please enter the batch number.'],
            'expiry_date' => ['Please enter the expiry date.'],
        ]]);
    }

    public function test_stock_pages_show_the_data_from_the_database(): void
    {
        $this->get('/inventory')->assertOk()->assertSee('Gardenia O.C White')->assertSee('Low Stock');
        $this->get('/stock-movements')->assertOk()->assertSee('Gardenia O.C White')->assertSee('Opening stock');
    }

    public function test_product_form_messages_are_shown_for_each_field(): void
    {
        $product = Product::first();

        $this->putJson('/inventory/'.$product->product_id, [])->assertStatus(422)->assertJson([
            'errors' => [
                'product_name' => ['Please enter the product name.'],
                'category_id' => ['Please select a category.'],
                'minimum_stock_level' => ['Please enter the minimum stock level.'],
            ],
        ]);
    }
}
