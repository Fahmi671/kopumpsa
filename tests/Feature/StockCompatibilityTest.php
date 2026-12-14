<?php

namespace Tests\Feature;

use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Compatibility (Interoperability): the stock movements work with the other modules, section 5.1.3. */
class StockCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    private const NAME = 'Gardenia O.C White';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StockInventorySeeder::class);
        $this->actingAs(User::where('username', 'staff')->first());
    }

    private function productId(): int
    {
        return Product::where('product_name', self::NAME)->firstOrFail()->product_id;
    }

    private function move(string $batchNumber, string $type, int $quantity)
    {
        return $this->postJson('/stock-movements', [
            'product_id' => $this->productId(),
            'batch_number' => $batchNumber,
            'movement_type' => $type,
            'quantity' => $quantity,
            'movement_date' => now()->toDateString(),
            'note' => 'test',
        ]);
    }

    private function product(): array
    {
        return collect($this->getJson('/inventory')->original->getData()['products'])->firstWhere('name', self::NAME);
    }

    public function test_tc01_a_batch_from_stock_in_can_get_an_expiry_date_in_the_expiry_module(): void
    {
        $this->move('GDN-NEW', 'Stock In', 6)->assertOk();
        $this->get('/expiry-records')->assertOk()->assertSee('GDN-NEW');

        $this->postJson('/expiry-records', [
            'product_id' => $this->productId(),
            'batch_number' => 'GDN-NEW',
            'expiry_date' => now()->addDays(30)->toDateString(),
        ])->assertStatus(201);

        $this->assertSame(1, ExpiryRecord::count());
    }

    public function test_tc02_the_expiry_record_shows_the_quantity_after_a_stock_out(): void
    {
        $this->move('GDN-NEW', 'Stock In', 6)->assertOk();
        $this->postJson('/expiry-records', [
            'product_id' => $this->productId(),
            'batch_number' => 'GDN-NEW',
            'expiry_date' => now()->addDays(30)->toDateString(),
        ])->assertStatus(201);

        $this->move('GDN-NEW', 'Stock Out', 2)->assertOk();

        $this->assertSame(4, (int) ExpiryRecord::withQuantity()->first()->quantity);
    }

    public function test_tc03_a_stock_out_is_shown_in_the_stock_report(): void
    {
        $before = $this->get('/inventory-reports?report=low_stock')->viewData('stats');

        $this->move('GDN-002', 'Stock Out', 7)->assertOk();

        $after = $this->get('/inventory-reports?report=low_stock')->viewData('stats');
        $this->assertSame($before['Out of Stock'] + 1, $after['Out of Stock']);
    }

    public function test_tc04_deleting_the_stock_in_that_holds_the_expiry_date_moves_or_removes_it(): void
    {
        $this->move('GDN-TWO', 'Stock In', 5)->assertOk();
        $this->move('GDN-TWO', 'Stock In', 3)->assertOk();
        $this->postJson('/expiry-records', [
            'product_id' => $this->productId(),
            'batch_number' => 'GDN-TWO',
            'expiry_date' => now()->addDays(30)->toDateString(),
        ])->assertStatus(201);

        [$first, $second] = StockMovement::where('batch_number', 'GDN-TWO')->orderBy('movement_id')->get()->all();
        $this->assertSame($first->movement_id, ExpiryRecord::first()->movement_id);

        $this->deleteJson('/stock-movements/'.$first->movement_id)->assertOk();
        $this->assertSame($second->movement_id, ExpiryRecord::first()->movement_id);

        $this->deleteJson('/stock-movements/'.$second->movement_id)->assertOk();
        $this->assertSame(0, ExpiryRecord::count());
    }

    public function test_tc05_a_minimum_level_changed_in_product_management_changes_the_stock_status(): void
    {
        $product = Product::findOrFail($this->productId());
        $this->assertSame('Low Stock', $this->product()['status']);

        $this->putJson('/products/'.$product->product_id, [
            'product_name' => $product->product_name,
            'product_code' => $product->product_code,
            'category_id' => $product->category_id,
            'selling_price' => $product->selling_price,
            'is_available' => true,
            'minimum_stock_level' => 1,
        ])->assertOk();

        $this->assertSame('In Stock', $this->product()['status']);
    }
}
