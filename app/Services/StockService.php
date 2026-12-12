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
 * A batch is the product and batch number on its movements; the product row is locked while it changes.
 */
class StockService
{
    private const MOVEMENT_FIELDS = ['product_id', 'batch_number', 'movement_type', 'quantity', 'movement_date', 'note'];

    /** Record a new Stock In or Stock Out. */
    public function record(User $user, array $data): StockMovement
    {
        return DB::transaction(function () use ($user, $data) {
            $product = Product::lockForUpdate()->findOrFail($data['product_id']);

            $final = StockMovement::batchQuantity($product->product_id, $data['batch_number'])
                + $this->effect($data['movement_type'], (int) $data['quantity']);

            if ($final < 0) {
                throw StockException::insufficient();
            }

            $movement = StockMovement::create([
                'product_id' => $product->product_id,
                'batch_number' => $data['batch_number'],
                'user_id' => $user->getKey(),
                'movement_type' => $data['movement_type'],
                'quantity' => (int) $data['quantity'],
                'movement_date' => $data['movement_date'],
                'note' => $data['note'] ?? null,
            ]);

            $this->assertNotNegative($movement);
            $this->audit($movement, $user, 'recorded', null, $this->snapshot($movement));
            ExpiryRecord::bumpReportCacheVersion();

            return $movement;
        });
    }

    /** Edit a movement: the old effect is removed and the new effect is added. The batch stays the same. */
    public function update(User $user, StockMovement $movement, array $data): StockMovement
    {
        return DB::transaction(function () use ($user, $movement, $data) {
            $product = Product::lockForUpdate()->findOrFail($movement->product_id);
            $movement = StockMovement::lockForUpdate()->findOrFail($movement->getKey());
            $before = $this->snapshot($movement);

            $final = StockMovement::batchQuantity($movement->product_id, $movement->batch_number)
                - $this->effect($movement->movement_type, (int) $movement->quantity)
                + $this->effect($data['movement_type'], (int) $data['quantity']);

            if ($final < 0) {
                throw $data['movement_type'] === 'Stock Out'
                    ? StockException::insufficient()
                    : StockException::wouldBeNegative($product->product_name);
            }

            if ($data['movement_type'] !== 'Stock In') {
                $this->releaseExpiryRecord($movement);
            }

            $movement->update([
                'movement_type' => $data['movement_type'],
                'quantity' => (int) $data['quantity'],
                'movement_date' => $data['movement_date'],
                'note' => $data['note'] ?? null,
            ]);

            $this->assertNotNegative($movement);
            $this->audit($movement, $user, 'edited', $before, $this->snapshot($movement->fresh()));
            ExpiryRecord::bumpReportCacheVersion();

            return $movement;
        });
    }

    /** Delete a movement: its effect is removed from the batch, and the audit trail keeps the old values. */
    public function delete(User $user, StockMovement $movement): void
    {
        DB::transaction(function () use ($user, $movement) {
            $product = Product::lockForUpdate()->findOrFail($movement->product_id);
            $movement = StockMovement::lockForUpdate()->findOrFail($movement->getKey());

            $final = StockMovement::batchQuantity($movement->product_id, $movement->batch_number)
                - $this->effect($movement->movement_type, (int) $movement->quantity);

            if ($final < 0) {
                throw StockException::wouldBeNegative($product->product_name);
            }

            $this->releaseExpiryRecord($movement);
            $this->audit($movement, $user, 'deleted', $this->snapshot($movement), []);
            $movement->delete();
            ExpiryRecord::bumpReportCacheVersion();
        });
    }

    /**
     * Called before a movement stops being a Stock In of its batch: the expiry date moves
     * to another Stock In of the batch, or is removed when there is none.
     */
    private function releaseExpiryRecord(StockMovement $movement): void
    {
        $record = $movement->expiryRecord()->first();

        if (! $record) {
            return;
        }

        $other = StockMovement::where('product_id', $movement->product_id)
            ->where('batch_number', $movement->batch_number)
            ->where('movement_type', 'Stock In')
            ->whereKeyNot($movement->getKey())
            ->min('movement_id');

        $other ? $record->update(['movement_id' => $other]) : $record->delete();
    }

    public function updateProduct(Product $product, array $data): Product
    {
        $product->update([
            'category_id' => $data['category_id'],
            'product_name' => $data['product_name'],
            'minimum_stock_level' => $data['minimum_stock_level'],
        ]);

        return $product;
    }

    /** Delete a product together with its movement history; expiry records follow by cascade. */
    public function deleteProduct(Product $product): void
    {
        DB::transaction(function () use ($product) {
            $product->stockMovements()->delete();
            $product->suppliers()->detach();
            $product->delete();
            ExpiryRecord::bumpReportCacheVersion();
        });
    }

    private function effect(string $type, int $quantity): int
    {
        return $type === 'Stock In' ? $quantity : -$quantity;
    }

    /** Executable assertion: a batch must never go below 0. */
    private function assertNotNegative(StockMovement $movement): void
    {
        if (StockMovement::batchQuantity($movement->product_id, $movement->batch_number) < 0) {
            throw new LogicException('Stock quantity became negative for batch '.$movement->batch_number);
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
}
