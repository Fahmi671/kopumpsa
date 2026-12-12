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
            $batch = isset($data['expiry_id'])
                ? ExpiryRecord::with('product')->lockForUpdate()->findOrFail($data['expiry_id'])
                : $this->batchForStockIn($data);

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
            ExpiryRecord::bumpReportCacheVersion();

            return $movement;
        });
    }

    /**
     * Stock In with a batch number: the batch is created when it is new, so that it also
     * appears in Expiry Date Monitoring. An existing batch must keep its expiry date.
     */
    private function batchForStockIn(array $data): ExpiryRecord
    {
        $batch = ExpiryRecord::with('product')
            ->where('product_id', $data['product_id'])
            ->where('batch_number', $data['batch_number'])
            ->lockForUpdate()
            ->first();

        if (! $batch) {
            $batch = ExpiryRecord::create([
                'product_id' => $data['product_id'],
                'batch_number' => $data['batch_number'],
                'quantity' => 0,
                'expiry_date' => $data['expiry_date'],
            ])->load('product');

            return $batch;
        }

        if ($batch->expiry_date->format('Y-m-d') !== date('Y-m-d', strtotime($data['expiry_date']))) {
            throw StockException::batchHasOtherExpiry($batch->batch_number, $batch->expiry_date->format('d/m/Y'));
        }

        return $batch;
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
            ExpiryRecord::bumpReportCacheVersion();

            return $movement;
        });
    }

    /** Delete a movement: its effect is removed from the batch, and the audit trail keeps the old values. */
    public function delete(User $user, StockMovement $movement): void
    {
        DB::transaction(function () use ($user, $movement) {
            $movement = StockMovement::lockForUpdate()->findOrFail($movement->getKey());
            $batch = ExpiryRecord::with('product')->lockForUpdate()->findOrFail($movement->expiry_id);

            $final = $batch->quantity - $this->effect($movement->movement_type, (int) $movement->quantity);

            if ($final < 0) {
                throw StockException::wouldBeNegative($batch->product->product_name);
            }

            $batch->quantity = $final;
            $batch->save();
            $this->assertNotNegative($batch);

            $this->audit($movement, $user, 'deleted', $this->snapshot($movement), []);
            $movement->delete();
            ExpiryRecord::bumpReportCacheVersion();
        });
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

}
