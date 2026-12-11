<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Real items sold at the FK KOOP, grouped by supplier.
 * Every quantity is the total of its Stock In minus its Stock Out records.
 * Use "php artisan migrate:fresh --seed" so that no old data stays in the database.
 */
class StockInventorySeeder extends Seeder
{
    public function run(): void
    {
        $staff = User::firstOrCreate(['username' => 'staff'], ['password' => 'password']);

        foreach (['Bread & Bakery', 'Snacks & Confectionery', 'Drinks', 'Dairy & UHT Milk', 'Stationery'] as $name) {
            Category::firstOrCreate(['category_name' => $name]);
        }

        // name, category, selling price, cost price, unit, minimum level, opening stock, later movements [type, quantity, days ago]
        $suppliers = [
            ["Daily's", 'DLY', 5, [
                ['Strawberry Roll', 'Bread & Bakery', 1.10, 0.92, 'unit', 10, 0, []],
                ['Sweet Corn Roll', 'Bread & Bakery', 1.10, 0.92, 'unit', 10, 16, [['Stock Out', 4, 1]]],
                ['Banana Choc Coated', 'Bread & Bakery', 1.30, 1.10, 'unit', 10, 8, []],
                ['Blueberry Lychee Roll', 'Bread & Bakery', 1.50, 1.23, 'unit', 10, 20, [['Stock Out', 6, 1]]],
                ['Butter Sugar Bun 4pcs', 'Bread & Bakery', 4.00, 3.35, 'unit', 5, 10, [['Stock Out', 3, 2]]],
            ]],
            ['Gardenia', 'GDN', 6, [
                ['Gardenia Fluffy 6 Buns Red Bean', 'Bread & Bakery', 4.20, 3.53, 'unit', 5, 8, []],
                ['Gardenia O.C White', 'Bread & Bakery', 3.00, 2.55, 'unit', 10, 12, [['Stock Out', 5, 1]]],
                ['Gardenia Puazz Black Pepper', 'Bread & Bakery', 1.60, 1.28, 'unit', 10, 18, []],
                ['Gardenia Puazz Sambal Mackerel', 'Bread & Bakery', 2.60, 2.08, 'unit', 10, 6, []],
                ['Gardenia Quick Bites Black Forest', 'Bread & Bakery', 1.70, 1.36, 'unit', 10, 14, []],
            ]],
            ['SK Mahkota', 'SKM', 120, [
                ['Choco Mucho Peanut Butter', 'Snacks & Confectionery', 1.00, 0.70, 'unit', 10, 30, [['Stock Out', 8, 3]]],
                ['Mr. Potato Barbecue Botol', 'Snacks & Confectionery', 5.80, 4.48, 'unit', 10, 14, []],
                ['Mentos Roll Fruit', 'Snacks & Confectionery', 1.90, 1.43, 'unit', 10, 24, []],
                ['Mr. Potato Hot & Spicy 90g Packet', 'Snacks & Confectionery', 4.00, 3.07, 'unit', 10, 8, []],
                ['Wonda Coffee Original', 'Drinks', 3.00, 2.25, 'unit', 12, 24, [['Stock Out', 6, 2]]],
                ['Wonda Latte', 'Drinks', 3.00, 2.25, 'unit', 12, 14, [['Stock Out', 4, 2]]],
                ['DL UHT Chocolate 200ml', 'Dairy & UHT Milk', 2.10, 1.58, 'unit', 10, 18, []],
                ['DL UHT Full Cream 1L', 'Dairy & UHT Milk', 9.00, 6.79, 'unit', 10, 12, []],
                ['Chipsmore Mini Double Choc', 'Snacks & Confectionery', 2.80, 2.18, 'unit', 10, 14, []],
            ]],
            ['Merison', 'MRS', 200, [
                ['100 Plus 500ml Active', 'Drinks', 2.70, 1.74, 'unit', 15, 7, []],
                ['100 Plus Can 325ml Original', 'Drinks', 2.00, 1.46, 'unit', 15, 24, []],
                ['100 Plus 500ml Zero Grape', 'Drinks', 2.70, 1.74, 'unit', 15, 24, []],
                ['F&N 1.1L Strawberry', 'Drinks', 2.50, 2.38, 'unit', 5, 8, [['Stock Out', 2, 3]]],
                ['F&N 1L Laici', 'Drinks', 3.00, 2.31, 'unit', 5, 8, []],
                ['F&N Can 300ml Cincau', 'Drinks', 1.40, 1.09, 'unit', 10, 12, []],
                ['F&N Est Cola 280ml', 'Drinks', 1.00, 0.82, 'unit', 20, 30, []],
                ['F&N Seasons 380ml Soya', 'Drinks', 2.30, 1.76, 'unit', 10, 14, []],
            ]],
            ['Uncle Gan', 'UNG', 1825, [
                ['Gam Gajah 3 Second', 'Stationery', 2.90, 2.00, 'unit', 5, 12, []],
                ['Gam Kaut LA188 20ml', 'Stationery', 3.90, 3.00, 'unit', 5, 8, []],
                ['Gam Roller', 'Stationery', 1.50, 1.15, 'unit', 10, 12, []],
                ['Grabbit Correction Pen', 'Stationery', 2.40, 1.86, 'unit', 5, 3, []],
                ['Gunting AC-292', 'Stationery', 2.80, 2.00, 'unit', 5, 10, []],
                ['HP Ink Advantage 682', 'Stationery', 42.00, 38.00, 'unit', 5, 8, []],
                ['Kad Manila', 'Stationery', 1.20, 0.80, 'unit', 10, 30, []],
                ['M&G Neon Sticky Notes YS-183', 'Stationery', 3.10, 2.40, 'unit', 10, 14, []],
                ['Masking Tape 18mm', 'Stationery', 3.50, 2.50, 'unit', 10, 12, []],
                ['Mini Stapler Acura', 'Stationery', 3.40, 2.50, 'unit', 10, 12, []],
            ]],
            ['CLF', 'CLF', 365, [
                ['Doublemint Blackcurrant', 'Snacks & Confectionery', 6.60, 5.10, 'unit', 10, 14, []],
                ['Doublemint Gold', 'Snacks & Confectionery', 3.90, 3.00, 'unit', 10, 4, []],
                ['Doublemint Tube Strawberry', 'Snacks & Confectionery', 3.10, 2.40, 'unit', 10, 14, []],
                ['Doublemint Pellet Blackcurrant', 'Snacks & Confectionery', 1.50, 1.13, 'unit', 10, 16, []],
                ["Doublemint Wrigley's Peppermint", 'Snacks & Confectionery', 1.20, 0.90, 'unit', 10, 0, []],
            ]],
        ];

        $number = 0;

        foreach ($suppliers as [$supplier, $prefix, $expiryDays, $items]) {
            foreach ($items as $index => [$name, $category, $price, $cost, $unit, $minimum, $opening, $movements]) {
                $number++;

                $product = Product::updateOrCreate(['product_code' => 'FKP'.str_pad((string) $number, 3, '0', STR_PAD_LEFT)], [
                    'category_id' => Category::where('category_name', $category)->value('category_id'),
                    'product_name' => $name,
                    'selling_price' => $price,
                    'unit' => $unit,
                    'minimum_stock_level' => $minimum,
                    'description' => 'Supplier: '.$supplier.' | Cost: RM'.number_format($cost, 2),
                    'is_available' => $opening > 0,
                ]);

                $batch = ExpiryRecord::firstOrCreate(
                    ['product_id' => $product->product_id, 'batch_number' => $prefix.'-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)],
                    ['quantity' => 0, 'expiry_date' => now()->addDays($expiryDays)->toDateString()]
                );

                if (StockMovement::where('expiry_id', $batch->expiry_id)->exists()) {
                    continue; // already seeded
                }

                $all = $opening > 0 ? [['Stock In', $opening, 30, 'Opening stock']] : [];

                foreach ($movements as [$type, $quantity, $daysAgo]) {
                    $all[] = [$type, $quantity, $daysAgo, 'Daily sales at the coop'];
                }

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
}
