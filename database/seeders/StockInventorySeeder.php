<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample data for the Stock and Inventory Management module.
 * Every quantity is the total of its Stock In minus its Stock Out records.
 */
class StockInventorySeeder extends Seeder
{
    public function run(): void
    {
        $staff = User::firstOrCreate(['username' => 'staff'], ['password' => 'password']);

        foreach (['Drinks', 'Instant Food', 'Bread & Bakery', 'Dairy & Chilled', 'Rice & Dry Goods', 'Cooking Essentials', 'Canned Food', 'Snacks'] as $name) {
            Category::firstOrCreate(['category_name' => $name]);
        }

        // code, name, category, price, unit, minimum, batch, expiry in days, opening stock, later movements [type, quantity, days ago, note]
        $products = [
            ['FKP001', 'Mineral Water 500ml', 'Drinks', 1.00, 'bottle', 15, 'WAT-2610', 120, 7, []],
            ['FKP002', 'Instant Noodles Chicken', 'Instant Food', 1.50, 'packet', 20, 'NDL-2610', 210, 42, []],
            ['FKP003', 'White Bread 400g', 'Bread & Bakery', 3.20, 'loaf', 12, 'BRD-1610', 3, 12, [['Stock Out', 5, 1, 'Daily sales at campus grocery']]],
            ['FKP004', 'Fresh Milk 1L', 'Dairy & Chilled', 6.50, 'carton', 10, 'MLK-1510', 2, 8, [['Stock Out', 3, 2, 'Sold to university students']]],
            ['FKP005', 'Grade A Eggs 10s', 'Dairy & Chilled', 7.90, 'tray', 8, 'EGG-1410', -2, 0, []],
            ['FKP006', 'White Rice 5kg', 'Rice & Dry Goods', 18.90, 'bag', 10, 'RIC-2609', 300, 6, [['Stock In', 10, 2, 'Weekly grocery restock']]],
            ['FKP007', 'Chocolate Malt Drink 1kg', 'Drinks', 16.90, 'tin', 6, 'MLT-2609', 90, 4, []],
            ['FKP008', 'Cooking Oil 1kg', 'Cooking Essentials', 8.50, 'bottle', 8, 'OIL-2609', 180, 11, []],
            ['FKP009', 'Canned Sardines 155g', 'Canned Food', 4.20, 'can', 12, 'SRD-2608', 240, 26, []],
            ['FKP010', 'Chocolate Biscuits 200g', 'Snacks', 3.80, 'packet', 10, 'BSC-1610', 150, 10, [['Stock Out', 7, 3, 'Campus shop sales']]],
            ['FKP011', 'Cup Noodles Curry', 'Instant Food', 2.80, 'cup', 10, 'CUP-2610', 200, 15, []],
            ['FKP012', 'Yogurt Drink 250ml', 'Dairy & Chilled', 2.00, 'bottle', 10, 'YGT-1510', 5, 6, []],
        ];

        foreach ($products as [$code, $name, $category, $price, $unit, $minimum, $batchNumber, $expiryDays, $opening, $movements]) {
            $product = Product::updateOrCreate(['product_code' => $code], [
                'category_id' => Category::where('category_name', $category)->value('category_id'),
                'product_name' => $name,
                'selling_price' => $price,
                'unit' => $unit,
                'minimum_stock_level' => $minimum,
                'description' => $name,
                'is_available' => $opening > 0,
            ]);

            $batch = ExpiryRecord::firstOrCreate(
                ['product_id' => $product->product_id, 'batch_number' => $batchNumber],
                ['quantity' => 0, 'expiry_date' => now()->addDays($expiryDays)->toDateString()]
            );

            if (StockMovement::where('expiry_id', $batch->expiry_id)->exists()) {
                continue; // already seeded
            }

            $all = $opening > 0 ? [['Stock In', $opening, 30, 'Opening stock']] : [];
            $all = array_merge($all, $movements);

            foreach ($all as [$type, $quantity, $daysAgo, $note]) {
                StockMovement::create([
                    'expiry_id' => $batch->expiry_id,
                    'user_id' => $staff->user_id,
                    'movement_type' => $type,
                    'quantity' => $quantity,
                    'movement_date' => now()->subDays($daysAgo)->toDateString(),
                    'note' => $note,
                ]);
                $batch->quantity += $type === 'Stock In' ? $quantity : -$quantity;
            }

            $batch->save();
        }
    }
}
