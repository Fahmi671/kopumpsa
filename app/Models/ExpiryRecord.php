<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/** An expiry date that staff added to a batch. Product, batch number and quantity come from its stock movements. */
class ExpiryRecord extends Model
{
    use HasFactory;

    protected $primaryKey = 'expiry_id';

    protected $fillable = [
        'movement_id',
        'expiry_date',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
        ];
    }

    /** The Stock In that the date is linked to. */
    public function movement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'movement_id', 'movement_id');
    }

    /** Selects the batch quantity together with the records, so lists need no query per row. */
    public function scopeWithQuantity(Builder $query): void
    {
        $query->addSelect(['quantity' => StockMovement::query()
            ->from('stock_movements as m')
            ->join('stock_movements as s', fn ($join) => $join
                ->on('s.product_id', '=', 'm.product_id')
                ->on('s.batch_number', '=', 'm.batch_number'))
            ->whereColumn('s.movement_id', 'expiry_records.movement_id')
            ->selectRaw(StockMovement::netSum('m'))]);
    }

    public function getProductAttribute(): Product
    {
        return $this->movement->product;
    }

    public function getProductIdAttribute(): int
    {
        return (int) $this->movement->product_id;
    }

    public function getBatchNumberAttribute(): string
    {
        return $this->movement->batch_number;
    }

    public function getQuantityAttribute(): int
    {
        return (int) ($this->attributes['quantity']
            ?? StockMovement::batchQuantity($this->product_id, $this->batch_number));
    }

    /** Signed day count until expiry; negative means overdue. */
    protected function daysUntilExpiry(): int
    {
        $expiry = Carbon::parse($this->expiry_date)->startOfDay()->getTimestamp();
        $today = Carbon::today()->getTimestamp();

        return (int) round(($expiry - $today) / 86400);
    }

    public function getStatusAttribute(): string
    {
        $days = $this->daysUntilExpiry();

        if ($days < 0) {
            return 'Expired';
        }

        if ($days <= 7) {
            return 'Expiring Soon';
        }

        return 'Normal';
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'Expired' => 'red',
            'Expiring Soon' => 'yellow',
            default => 'green',
        };
    }

    public function getDaysLeftLabelAttribute(): string
    {
        $days = $this->daysUntilExpiry();

        if ($days < 0) {
            return abs($days) . ' days overdue';
        }

        return $days === 0 ? 'Today' : "{$days} days";
    }

    /** Counts of every record by status, for the stat cards. */
    public static function statusCounts(): array
    {
        $all = static::all();

        return [
            'Normal' => $all->filter(fn ($r) => $r->status === 'Normal')->count(),
            'Expiring Soon' => $all->filter(fn ($r) => $r->status === 'Expiring Soon')->count(),
            'Expired' => $all->filter(fn ($r) => $r->status === 'Expired')->count(),
            'Total' => $all->count(),
        ];
    }

    /**
     * Current report-cache generation number. Bumped by bumpReportCacheVersion()
     * whenever a record changes, so cached report results never go stale.
     *
     * Note: Cache::increment() is not used here because the database cache
     * driver does not auto-create a missing key, unlike Redis/Memcached.
     */
    public static function reportCacheVersion(): int
    {
        return (int) Cache::get('expiry_reports_version', 1);
    }

    public static function bumpReportCacheVersion(): void
    {
        Cache::put('expiry_reports_version', static::reportCacheVersion() + 1, now()->addYear());
    }
}
