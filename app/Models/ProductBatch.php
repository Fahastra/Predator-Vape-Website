<?php

namespace App\Models;

use App\Enums\BatchStatus;
use App\Enums\ExpiryAlertTier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ProductBatch extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'product_id',
        'purchase_item_id',
        'batch_code',
        'expired_date',
        'qty_initial',
        'qty_remaining',
        'unit_cost',
        'received_at',
        'status',
        'last_alert_tier',
        'last_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'expired_date' => 'date',
            'qty_initial' => 'integer',
            'qty_remaining' => 'integer',
            'unit_cost' => 'decimal:2',
            'received_at' => 'datetime',
            'status' => BatchStatus::class,
            'last_alert_tier' => ExpiryAlertTier::class,
            'last_notified_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('product_batch')
            ->logOnly(['qty_remaining', 'status', 'expired_date', 'last_alert_tier'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName) => "Batch {$this->batch_code} ({$eventName})");
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    public function saleItemBatches(): HasMany
    {
        return $this->hasMany(SaleItemBatch::class);
    }

    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeSellable(Builder $query): Builder
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        return $query
            ->where('status', BatchStatus::Active->value)
            ->where('qty_remaining', '>', 0)
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('expired_date')
                    ->orWhereDate('expired_date', '>', $today);
            });
    }

    public function scopeExpiringWithinDays(Builder $query, int $days = 180): Builder
    {
        $threshold = Carbon::today('Asia/Jakarta')->addDays($days)->toDateString();

        return $query
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Expired->value])
            ->where('qty_remaining', '>', 0)
            ->whereNotNull('expired_date')
            ->whereDate('expired_date', '<=', $threshold);
    }

    public function isExpired(): bool
    {
        if ($this->expired_date === null) {
            return false;
        }

        return $this->expired_date->lessThanOrEqualTo(Carbon::today('Asia/Jakarta'));
    }

    public function daysUntilExpiry(): ?int
    {
        if ($this->expired_date === null) {
            return null;
        }

        return (int) Carbon::today('Asia/Jakarta')->diffInDays($this->expired_date, false);
    }
}
