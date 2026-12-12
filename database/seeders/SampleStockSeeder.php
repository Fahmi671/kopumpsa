<?php

namespace Database\Seeders;

use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

/**
 * Sample data only: 2 to 5 batches per product with Stock In and Stock Out, and an expiry date for
 * every batch of a product that can expire. Run after StockInventorySeeder:
 * php artisan db:seed --class=SampleStockSeeder
 * Safe to run again: it only adds the batches and dates that are missing.
 */
class SampleStockSeeder extends Seeder
{
    private const NO_EXPIRY = ['Stationery'];

    public function run(StockService $stock): void
    {
        mt_srand(2026);
        $staff = User::where('username', 'staff')->firstOrFail();
        $sizes = [3, 4, 5, 2]; // batches per product, repeated down the list

        foreach (Product::with('category')->orderBy('product_id')->get()->values() as $i => $product) {
            $batches = StockMovement::batches()->where('product_id', $product->product_id)->get()->pluck('batch_number');
            $base = $this->baseNumber($product, $batches->first());

            for ($n = 2; $batches->count() < $sizes[$i % 4]; $n++) {
                $batchNumber = $batches->isEmpty() ? $base : $base.'-'.$n;

                if ($batches->contains($batchNumber)) {
                    continue;
                }

                $this->addBatch($stock, $staff, $product, $batchNumber);
                $batches->push($batchNumber);
            }

            if (! in_array($product->category?->category_name, self::NO_EXPIRY)) {
                $this->addExpiryDates($product, $batches);
            }
        }

        ExpiryRecord::bumpReportCacheVersion();
    }

    private function baseNumber(Product $product, ?string $existing): string
    {
        return $existing ? substr($existing, 0, 7) : 'SMP-'.str_pad((string) $product->product_id, 3, '0', STR_PAD_LEFT);
    }

    private function addBatch(StockService $stock, User $staff, Product $product, string $batchNumber): void
    {
        $bread = $product->category?->category_name === 'Bread & Bakery';
        $receivedDaysAgo = $bread ? mt_rand(0, 12) : mt_rand(3, 60);
        $received = mt_rand(12, 40);

        $move = fn (string $type, int $quantity, int $daysAgo, string $note) => $stock->record($staff, [
            'product_id' => $product->product_id,
            'batch_number' => $batchNumber,
            'movement_type' => $type,
            'quantity' => $quantity,
            'movement_date' => now()->subDays($daysAgo)->toDateString(),
            'note' => $note,
        ]);

        $move('Stock In', $received, $receivedDaysAgo, 'Supplier delivery');

        // One or two sales, always leaving some stock in the batch.
        $left = $received;
        foreach (range(1, mt_rand(1, 2)) as $sale) {
            $sold = mt_rand(1, intdiv($left, 2));
            $move('Stock Out', $sold, mt_rand(0, $receivedDaysAgo), 'Daily sales at the coop');
            $left -= $sold;
        }
    }

    private function addExpiryDates(Product $product, $batches): void
    {
        $bread = $product->category?->category_name === 'Bread & Bakery';

        foreach ($batches as $batchNumber) {
            $stockIns = StockMovement::where('product_id', $product->product_id)
                ->where('batch_number', $batchNumber)
                ->where('movement_type', 'Stock In');

            if (! (clone $stockIns)->exists() || ExpiryRecord::whereIn('movement_id', (clone $stockIns)->pluck('movement_id'))->exists()) {
                continue;
            }

            $first = (clone $stockIns)->orderBy('movement_id')->first();

            // Bread lasts 7 days from delivery (supplier note). Others: mostly fine, some expiring or expired.
            $roll = mt_rand(1, 100);
            $expiry = match (true) {
                $bread => $first->movement_date->copy()->addDays(7),
                $roll <= 10 => now()->subDays(mt_rand(1, 20)),
                $roll <= 25 => now()->addDays(mt_rand(0, 7)),
                default => now()->addDays(mt_rand(20, 360)),
            };

            ExpiryRecord::create(['movement_id' => $first->movement_id, 'expiry_date' => $expiry->toDateString()]);
        }
    }
}
