<?php

namespace App\Services;

use App\Exceptions\StockException;
use App\Models\ExpiryRecord;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockMovementAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Stock Logic (Business Layer).
 * Every change of quantity goes through this class, inside one database transaction.
 */
class StockService
{
    private const MOVEMENT_FIELDS = ['expiry_id', 'movement_type', 'quantity', 'movement_date', 'note'];

    /** Record a new Stock In or Stock Out. */
    public function record(User $user, array $data): StockMovement
    {
        return DB::transaction(function () use ($user, $data) {
            $batch = ExpiryRecord::with('product')->lockForUpdate()->findOrFail($data['expiry_id']);

            $final = $batch->quantity + $this->effect($data['movement_type'], (int) $data['quantity']);

            if ($final < 0) {
                throw StockException::insufficient();
            }

            $batch->quantity = $final;
            $batch->save();
            $this->assertNotNegative($batch);

            $movement = StockMovement::create([
                'expiry_id' => $batch->expiry_id,
                'user_id' => $user->getKey(),
                'movement_type' => $data['movement_type'],
                'quantity' => (int) $data['quantity'],
                'movement_date' => $data['movement_date'],
                'note' => $data['note'] ?? null,
            ]);

            $this->audit($movement, $user, 'recorded', null, $this->snapshot($movement));

            return $movement;
        });
    }

    /** Edit a movement: the old effect is removed and the new effect is added. */
    public function update(User $user, StockMovement $movement, array $data): StockMovement
    {
        return DB::transaction(function () use ($user, $movement, $data) {
            $oldId = (int) $movement->expiry_id;
            $newId = (int) $data['expiry_id'];

            $ids = array_values(array_unique([$oldId, $newId]));
            sort($ids);

            $batches = ExpiryRecord::with('product')
                ->whereIn('expiry_id', $ids)
                ->orderBy('expiry_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('expiry_id');

            $movement = StockMovement::lockForUpdate()->findOrFail($movement->getKey());
            $before = $this->snapshot($movement);

            $change = [$oldId => 0, $newId => 0];
            $change[$oldId] -= $this->effect($movement->movement_type, (int) $movement->quantity);
            $change[$newId] += $this->effect($data['movement_type'], (int) $data['quantity']);

            foreach ($change as $batchId => $delta) {
                $final = $batches[$batchId]->quantity + $delta;

                if ($final < 0) {
                    throw ($batchId === $newId && $data['movement_type'] === 'Stock Out')
                        ? StockException::insufficient()
                        : StockException::wouldBeNegative($batches[$batchId]->product->product_name);
                }
            }

            foreach ($change as $batchId => $delta) {
                $batches[$batchId]->quantity += $delta;
                $batches[$batchId]->save();
                $this->assertNotNegative($batches[$batchId]);
            }

            $movement->update([
                'expiry_id' => $newId,
                'movement_type' => $data['movement_type'],
                'quantity' => (int) $data['quantity'],
                'movement_date' => $data['movement_date'],
                'note' => $data['note'] ?? null,
            ]);

            $this->audit($movement, $user, 'edited', $before, $this->snapshot($movement->fresh()));

            return $movement;
        });
    }

    /** Add a product with one batch. The opening quantity is saved as a Stock In record. */
    public function createProduct(User $user, array $data): Product
    {
        return DB::transaction(function () use ($user, $data) {
            $product = Product::create([
                'category_id' => $data['category_id'],
                'product_code' => $this->nextProductCode(),
                'product_name' => $data['product_name'],
                'selling_price' => 0,
                'unit' => $data['unit'],
                'minimum_stock_level' => $data['minimum_stock_level'],
                'is_available' => true,
            ]);

            $batch = $product->expiryRecords()->create([
                'batch_number' => 'B001',
                'quantity' => 0,
                'expiry_date' => now()->addDays(30)->toDateString(),
            ]);

            if ((int) $data['quantity'] > 0) {
                $this->record($user, [
                    'expiry_id' => $batch->expiry_id,
                    'movement_type' => 'Stock In',
                    'quantity' => (int) $data['quantity'],
                    'movement_date' => now()->toDateString(),
                    'note' => 'Opening stock',
                ]);
            }

            return $product;
        });
    }

    public function updateProduct(Product $product, array $data): Product
    {
        $product->update([
            'category_id' => $data['category_id'],
            'product_name' => $data['product_name'],
            'unit' => $data['unit'],
            'minimum_stock_level' => $data['minimum_stock_level'],
        ]);

        return $product;
    }

    /** Delete a product together with its batches and movement history. */
    public function deleteProduct(Product $product): void
    {
        DB::transaction(function () use ($product) {
            $batchIds = $product->expiryRecords()->pluck('expiry_id');

            StockMovement::whereIn('expiry_id', $batchIds)->delete(); // audits are removed by cascade
            $product->expiryRecords()->delete();
            $product->suppliers()->detach();
            $product->delete();
        });
    }

    private function effect(string $type, int $quantity): int
    {
        return $type === 'Stock In' ? $quantity : -$quantity;
    }

    /** Executable assertion: the stored quantity must never be below 0. */
    private function assertNotNegative(ExpiryRecord $batch): void
    {
        if ((int) $batch->fresh()->quantity < 0) {
            throw new LogicException('Stock quantity became negative for batch '.$batch->batch_number);
        }
    }

    private function snapshot(StockMovement $movement): array
    {
        return collect($movement->only(self::MOVEMENT_FIELDS))
            ->map(fn ($value) => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value)
            ->all();
    }

    private function audit(StockMovement $movement, User $user, string $action, ?array $old, array $new): void
    {
        StockMovementAudit::create([
            'movement_id' => $movement->getKey(),
            'user_id' => $user->getKey(),
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }

    private function nextProductCode(): string
    {
        $number = (int) Product::max('product_id') + 1;

        do {
            $code = 'FKP'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
            $number++;
        } while (Product::where('product_code', $code)->exists());

        return $code;
    }
}
