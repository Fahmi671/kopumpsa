<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockMovement extends Model
{
    use HasFactory;

    protected $primaryKey = 'movement_id';

    protected $fillable = [
        'product_id',
        'batch_number',
        'user_id',
        'supplier_id',
        'movement_type',
        'quantity',
        'movement_date',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'date',
        ];
    }

    /** SQL for the stock left: total Stock In minus total Stock Out. No quantity is stored anywhere else. */
    public static function netSum(string $table = 'stock_movements'): string
    {
        return "COALESCE(SUM(CASE WHEN {$table}.movement_type = 'Stock In' THEN {$table}.quantity ELSE -{$table}.quantity END), 0)";
    }

    public static function batchQuantity(int $productId, string $batchNumber): int
    {
        return (int) static::query()
            ->where('product_id', $productId)
            ->where('batch_number', $batchNumber)
            ->selectRaw(static::netSum().' as net')
            ->value('net');
    }

    /** One row per batch: product, batch number, stock left and its first Stock In (null if it has none). */
    public static function batches(): Builder
    {
        return static::query()
            ->select('product_id', 'batch_number')
            ->selectRaw(static::netSum().' as quantity')
            ->selectRaw("MIN(CASE WHEN movement_type = 'Stock In' THEN movement_id END) as stock_in_id")
            ->groupBy('product_id', 'batch_number');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function expiryRecord(): HasOne
    {
        return $this->hasOne(ExpiryRecord::class, 'movement_id', 'movement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }
}
