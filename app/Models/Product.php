<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $primaryKey = 'product_id';

    protected $fillable = [
        'category_id',
        'product_code',
        'product_name',
        'selling_price',
        'description',
        'is_available',
        'minimum_stock_level',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'is_available' => 'boolean',
            'minimum_stock_level' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'product_id', 'product_id');
    }

    /** Selects every product's stock as current_quantity. */
    public function scopeWithStockQuantity(Builder $query): void
    {
        $query->addSelect(['current_quantity' => StockMovement::query()
            ->selectRaw(StockMovement::netSum())
            ->whereColumn('stock_movements.product_id', 'products.product_id')]);
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(
            Supplier::class,
            'supplier_product',
            'product_id',
            'supplier_id',
            'product_id',
            'supplier_id'
        );
    }

    /**
     * The only place where the stock status rule is written.
     * 0 = Out of Stock, 1 up to the minimum level = Low Stock, above the minimum level = In Stock.
     */
    public static function statusFor(int $quantity, int $minimumLevel): string
    {
        if ($quantity <= 0) {
            return 'Out of Stock';
        }

        return $quantity <= $minimumLevel ? 'Low Stock' : 'In Stock';
    }

    /** Total quantity of all batches of this product. */
    public function getStockQuantityAttribute(): int
    {
        if (array_key_exists('current_quantity', $this->attributes)) {
            return (int) $this->attributes['current_quantity'];
        }

        return (int) $this->stockMovements()->selectRaw(StockMovement::netSum().' as net')->value('net');
    }

    /** The status is calculated, so staff cannot type or change it. */
    public function getStockStatusAttribute(): string
    {
        return self::statusFor($this->stock_quantity, (int) $this->minimum_stock_level);
    }

    /** Counts of every product by stock status, for the stock-report stat cards. */
    public static function stockStatusCounts(): array
    {
        $products = static::withStockQuantity()->get();
        $counts = ['In Stock' => 0, 'Low Stock' => 0, 'Out of Stock' => 0];

        foreach ($products as $product) {
            $status = self::statusFor(
                (int) ($product->current_quantity ?? 0),
                (int) $product->minimum_stock_level
            );
            $counts[$status]++;
        }

        $counts['Total'] = $products->count();

        return $counts;
    }
}
