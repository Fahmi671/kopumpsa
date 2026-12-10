<?php

namespace App\Models;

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
        'unit',
        'description',
        'is_available',
        'minimum_stock_level',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function expiryRecords(): HasMany
    {
        return $this->hasMany(ExpiryRecord::class, 'product_id', 'product_id');
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class, 'supplier_product', 'product_id', 'supplier_id', 'product_id', 'supplier_id');
    }

    /** Counts of every product by stock status, for the stock-report stat cards. */
    public static function stockStatusCounts(): array
    {
        $products = static::withSum('expiryRecords as current_quantity', 'quantity')->get();

        $quantityOf = fn ($p) => $p->current_quantity ?? 0;

        return [
            'In Stock' => $products->filter(fn ($p) => $quantityOf($p) > $p->minimum_stock_level)->count(),
            'Low Stock' => $products->filter(fn ($p) => $quantityOf($p) > 0 && $quantityOf($p) <= $p->minimum_stock_level)->count(),
            'Out of Stock' => $products->filter(fn ($p) => $quantityOf($p) <= 0)->count(),
            'Total' => $products->count(),
        ];
    }
}
