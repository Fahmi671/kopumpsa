<?php

namespace Tests\Feature;

use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Functional Correctness: TC-07 and TC-08 of section 5.1.1. */
class ExpiryRecordValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StockInventorySeeder::class);
        $this->actingAs(User::where('username', 'staff')->first());
    }

    public function test_missing_expiry_date_is_rejected(): void
    {
        $product = Product::first();
        $before = ExpiryRecord::count();

        $this->post(route('expiry.store'), [
            'product_id' => $product->product_id,
            'batch_number' => 'TESTBATCH-NODATE',
            'quantity' => 5,
            'expiry_date' => '',
        ])->assertSessionHasErrors('expiry_date');

        $this->assertEquals($before, ExpiryRecord::count());
    }

    public function test_duplicate_batch_number_for_same_product_is_rejected(): void
    {
        $existing = ExpiryRecord::first();
        $before = ExpiryRecord::count();

        $this->post(route('expiry.store'), [
            'product_id' => $existing->product_id,
            'batch_number' => $existing->batch_number,
            'quantity' => 5,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ])->assertSessionHasErrors('batch_number');

        $this->assertEquals($before, ExpiryRecord::count());
    }

    public function test_same_batch_number_is_accepted_for_a_different_product(): void
    {
        $existing = ExpiryRecord::first();
        $otherProduct = Product::where('product_id', '!=', $existing->product_id)->first();
        $before = ExpiryRecord::count();

        $this->post(route('expiry.store'), [
            'product_id' => $otherProduct->product_id,
            'batch_number' => $existing->batch_number,
            'quantity' => 5,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertEquals($before + 1, ExpiryRecord::count());
    }
}
