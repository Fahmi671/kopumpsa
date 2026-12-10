<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class ExpiryRecord extends Model
{
    use HasFactory;

    protected $primaryKey = 'expiry_id';

    protected $fillable = [
        'product_id',
        'batch_number',
        'quantity',
        'expiry_date',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'expiry_id', 'expiry_id');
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
