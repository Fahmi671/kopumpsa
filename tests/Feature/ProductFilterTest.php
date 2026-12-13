<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\StockInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_name_and_availability_filters_cover_every_page(): void
    {
        $this->seed(StockInventorySeeder::class);
        $this->actingAs(User::where('username', 'staff')->first());
        $stationery = Category::where('category_name', 'Stationery')->value('category_id');
        $filtered = fn (array $query) => $this->get(route('products.index', $query))->assertOk()->viewData('products');

        $products = $filtered(['category_id' => $stationery]);
        $this->assertSame(Product::where('category_id', $stationery)->count(), $products->total());
        $this->assertSame([$stationery], $products->pluck('category_id')->unique()->values()->all());

        // Strawberry Roll was seeded first, so it is on the last page when nothing is filtered.
        $this->assertSame(['Strawberry Roll'], $filtered(['search' => 'Strawberry Roll'])->pluck('product_name')->all());
        $this->assertSame(Product::where('is_available', false)->count(), $filtered(['status' => '0'])->total());
    }
}
