<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Product extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'sku',
        'barcode',
        'category_id',
        'brand_id',
        'name',
        'product_type',
        'variant',
        'has_expiry',
        'buy_price',
        'sell_price',
        'min_stock_threshold',
        'image_path',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'has_expiry' => 'boolean',
            'buy_price' => 'decimal:2',
            'sell_price' => 'decimal:2',
            'min_stock_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('product')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName) => "Produk {$this->sku} - {$this->name} ({$eventName})");
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    public function sellableBatches(): HasMany
    {
        $today = now('Asia/Jakarta')->toDateString();

        return $this->hasMany(ProductBatch::class)
            ->where('status', BatchStatus::Active->value)
            ->where('qty_remaining', '>', 0)
            ->where(function (Builder $query) use ($today): void {
                $query->whereNull('expired_date')
                    ->orWhereDate('expired_date', '>', $today);
            });
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeWithSellableStock(Builder $query): Builder
    {
        return $query->withSum('sellableBatches as sellable_stock', 'qty_remaining');
    }

    public function hasAnyRemainingStock(): bool
    {
        return $this->batches()->where('qty_remaining', '>', 0)->exists();
    }
}
