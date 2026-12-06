<?php

namespace App\Notifications;

use App\Enums\ExpiryAlertTier;
use App\Models\ProductBatch;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BatchExpiryAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly ProductBatch $batch,
        private readonly ExpiryAlertTier $tier,
        private readonly int $daysLeft,
        private readonly string $recommendation,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $product = $this->batch->product;
        $isExpired = $this->tier === ExpiryAlertTier::Expired;

        $title = $isExpired
            ? "KRITIS: Batch {$this->batch->batch_code} Sudah Kedaluwarsa!"
            : "Peringatan {$this->tier->label()}: {$product?->name}";

        $message = $isExpired
            ? "{$product?->name} (Batch {$this->batch->batch_code}, sisa {$this->batch->qty_remaining} pcs) melewati tanggal kedaluwarsa ({$this->batch->expired_date?->format('d M Y')}). Penjualan otomatis diblokir; segera tarik dari rak & lakukan Expired Write-Off."
            : "{$product?->name} (Batch {$this->batch->batch_code}, sisa {$this->batch->qty_remaining} pcs) akan kedaluwarsa dalam {$this->daysLeft} hari ({$this->batch->expired_date?->format('d M Y')}). {$this->recommendation}";

        return [
            'batch_id' => $this->batch->id,
            'batch_code' => $this->batch->batch_code,
            'product_id' => $this->batch->product_id,
            'sku' => $product?->sku,
            'product_name' => $product?->name,
            'variant' => $product?->variant,
            'expired_date' => $this->batch->expired_date?->toDateString(),
            'expired_date_formatted' => $this->batch->expired_date?->format('d M Y'),
            'days_left' => $this->daysLeft,
            'qty_remaining' => (int) $this->batch->qty_remaining,
            'tier' => $this->tier->value,
            'tier_label' => $this->tier->label(),
            'is_expired' => $isExpired,
            'title' => $title,
            'message' => $message,
            'recommendation' => $this->recommendation,
        ];
    }
}
