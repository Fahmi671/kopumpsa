<?php

namespace Tests\Feature;

use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Functional Correctness: TC-07 and TC-08 of section 5.1.1, and how expiry records follow stock. */
class ExpiryRecordValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StockInventorySeeder::class);
        $this->actingAs(User::where('username', 'staff')->first());
    }

    private function add(string $batchNumber, ?int $productId = null, ?string $date = null)
    {
        return $this->postJson(route('expiry.store'), [
            'product_id' => $productId ?? StockMovement::where('batch_number', $batchNumber)->value('product_id'),
            'batch_number' => $batchNumber,
            'expiry_date' => $date ?? now()->addDays(30)->toDateString(),
        ]);
    }

    private function stock(string $batchNumber, string $type, int $quantity)
    {
        return $this->postJson('/stock-movements', [
            'product_id' => Product::where('product_name', 'Gardenia O.C White')->value('product_id'),
            'batch_number' => $batchNumber,
            'movement_type' => $type,
            'quantity' => $quantity,
            'movement_date' => now()->toDateString(),
        ]);
    }

    public function test_missing_expiry_date_is_rejected(): void
    {
        $this->add('GDN-002', date: '')->assertStatus(422)->assertJsonStructure(['errors' => ['expiry_date']]);

        $this->assertSame(0, ExpiryRecord::count());
    }

    public function test_added_record_shows_the_quantity_from_stock_movements(): void
    {
        $this->add('GDN-002')->assertCreated();

        $record = ExpiryRecord::sole();
        $this->assertSame('GDN-002', $record->batch_number);
        $this->assertSame(7, $record->quantity);

        $this->stock('GDN-002', 'Stock Out', 2)->assertOk();

        $this->assertSame(5, ExpiryRecord::withQuantity()->sole()->quantity);
    }

    public function test_a_batch_cannot_get_a_second_record(): void
    {
        $this->add('GDN-002')->assertCreated();

        $this->add('GDN-002')->assertStatus(422)->assertJsonStructure(['errors' => ['batch_number']]);

        $this->assertSame(1, ExpiryRecord::count());
    }

    public function test_a_batch_without_stock_in_is_rejected(): void
    {
        $product = Product::where('product_name', 'Gardenia O.C White')->first();

        $this->add('NO-SUCH-BATCH', $product->product_id)->assertStatus(422);

        $this->assertSame(0, ExpiryRecord::count());
    }

    public function test_a_sold_out_batch_is_rejected(): void
    {
        $this->stock('GDN-002', 'Stock Out', 7)->assertOk();

        $this->add('GDN-002')->assertStatus(422);
    }

    public function test_same_batch_number_is_accepted_for_a_different_product(): void
    {
        $this->stock('MRS-001', 'Stock In', 3)->assertOk();
        $this->add('MRS-001', Product::where('product_name', 'Gardenia O.C White')->value('product_id'))->assertCreated();

        $this->add('MRS-001', Product::where('product_name', '100 Plus 500ml Active')->value('product_id'))->assertCreated();

        $this->assertSame(2, ExpiryRecord::count());
    }

    public function test_deleting_a_record_keeps_the_stock_movements(): void
    {
        $this->add('GDN-002')->assertCreated();
        $movements = StockMovement::count();

        $this->deleteJson(route('expiry.destroy', ExpiryRecord::sole()))->assertOk();

        $this->assertSame(0, ExpiryRecord::count());
        $this->assertSame($movements, StockMovement::count());
        $this->assertSame(7, StockMovement::batchQuantity(StockMovement::where('batch_number', 'GDN-002')->value('product_id'), 'GDN-002'));
        $this->add('GDN-002')->assertCreated();
    }

    public function test_deleting_the_linked_stock_in_moves_the_record_to_another_or_removes_it(): void
    {
        $this->stock('GDN-NEW', 'Stock In', 5)->assertOk();
        $this->stock('GDN-NEW', 'Stock In', 3)->assertOk();
        $this->add('GDN-NEW')->assertCreated();
        [$first, $second] = StockMovement::where('batch_number', 'GDN-NEW')->orderBy('movement_id')->get()->all();

        $this->deleteJson('/stock-movements/'.$first->movement_id)->assertOk();

        $this->assertSame($second->movement_id, ExpiryRecord::sole()->movement_id);

        $this->deleteJson('/stock-movements/'.$second->movement_id)->assertOk();

        $this->assertSame(0, ExpiryRecord::count());
    }
}
