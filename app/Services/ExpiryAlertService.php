<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\ExpiryAlertTier;
use App\Enums\UserRole;
use App\Models\ProductBatch;
use App\Models\User;
use App\Notifications\BatchExpiryAlertNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class ExpiryAlertService
{
    /**
     * Memindai seluruh batch aktif/expired yang memiliki tanggal kedaluwarsa dalam horizon <= 180 hari (6 bulan),
     * memperbarui status batch yang sudah lewat menjadi `expired`, dan mengirimkan notifikasi bertingkat anti-spam
     * ke seluruh pengguna Admin & Manager aktif.
     *
     * @return array{scanned: int, marked_expired: int, notifications_sent: int}
     */
    public function evaluateAll(): array
    {
        $todayWib = Carbon::today('Asia/Jakarta');
        $sixMonthsLater = $todayWib->copy()->addDays(180);

        $batches = ProductBatch::query()
            ->with('product:id,sku,name,variant,has_expiry')
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Expired->value])
            ->where('qty_remaining', '>', 0)
            ->whereNotNull('expired_date')
            ->whereDate('expired_date', '<=', $sixMonthsLater->toDateString())
            ->orderBy('expired_date')
            ->get();

        $recipients = $this->getAlertRecipients();

        $markedExpired = 0;
        $notificationsSent = 0;

        foreach ($batches as $batch) {
            $result = $this->evaluateBatch($batch, $recipients, $todayWib);
            if ($result['marked_expired']) {
                $markedExpired++;
            }
            if ($result['notified']) {
                $notificationsSent += $recipients->count();
            }
        }

        return [
            'scanned' => $batches->count(),
            'marked_expired' => $markedExpired,
            'notifications_sent' => $notificationsSent,
        ];
    }

    /**
     * Evaluasi satu batch spesifik (dipanggil oleh scheduler harian maupun saat barang baru masuk <= 6 bulan).
     *
     * @param  Collection<int, User>|null  $recipients
     * @return array{tier: ExpiryAlertTier, marked_expired: bool, notified: bool}
     */
    public function evaluateBatch(
        ProductBatch $batch,
        ?Collection $recipients = null,
        ?Carbon $todayWib = null,
    ): array {
        if ($batch->expired_date === null || $batch->qty_remaining <= 0) {
            return [
                'tier' => ExpiryAlertTier::None,
                'marked_expired' => false,
                'notified' => false,
            ];
        }

        $today = $todayWib ?? Carbon::today('Asia/Jakarta');
        $daysLeft = (int) $today->diffInDays($batch->expired_date, false);
        $targetTier = $this->resolveTier($daysLeft);

        if ($targetTier === ExpiryAlertTier::None) {
            return [
                'tier' => ExpiryAlertTier::None,
                'marked_expired' => false,
                'notified' => false,
            ];
        }

        $markedExpired = false;
        if ($targetTier === ExpiryAlertTier::Expired && $batch->status === BatchStatus::Active) {
            $batch->status = BatchStatus::Expired;
            $markedExpired = true;
        }

        $currentTier = $batch->last_alert_tier ?? ExpiryAlertTier::None;

        // Anti-spam: kirim notifikasi hanya jika naik tier eskalasi ATAU belum pernah dinotifikasi sama sekali
        $shouldNotify = $targetTier->severityRank() > $currentTier->severityRank()
            || $batch->last_notified_at === null;

        if ($shouldNotify) {
            $batch->loadMissing('product:id,sku,name,variant,has_expiry');
            $targetRecipients = $recipients ?? $this->getAlertRecipients();

            if ($targetRecipients->isNotEmpty()) {
                Notification::send(
                    $targetRecipients,
                    new BatchExpiryAlertNotification(
                        batch: $batch,
                        tier: $targetTier,
                        daysLeft: $daysLeft,
                        recommendation: $this->recommendationForTier($targetTier),
                    ),
                );
            }

            $batch->last_alert_tier = $targetTier;
            $batch->last_notified_at = Carbon::now('Asia/Jakarta');
        }

        if ($batch->isDirty()) {
            $batch->save();
        }

        return [
            'tier' => $targetTier,
            'marked_expired' => $markedExpired,
            'notified' => $shouldNotify,
        ];
    }

    public function resolveTier(int $daysLeft): ExpiryAlertTier
    {
        return match (true) {
            $daysLeft <= 0 => ExpiryAlertTier::Expired,
            $daysLeft <= 30 => ExpiryAlertTier::OneMonth,
            $daysLeft <= 90 => ExpiryAlertTier::ThreeMonths,
            $daysLeft <= 180 => ExpiryAlertTier::SixMonths,
            default => ExpiryAlertTier::None,
        };
    }

    public function recommendationForTier(ExpiryAlertTier $tier): string
    {
        return match ($tier) {
            ExpiryAlertTier::SixMonths => 'Pantau pergerakan penjualan dan prioritaskan display depan sesuai FEFO.',
            ExpiryAlertTier::ThreeMonths => 'Rekomendasi strategi promo bundling atau dorong penjualan lebih cepat.',
            ExpiryAlertTier::OneMonth => 'Prioritas tinggi: segera lakukan percepatan penjualan sebelum melewati tanggal kedaluwarsa.',
            ExpiryAlertTier::Expired => 'Penjualan diblokir otomatis. Tarik fisik barang dari rak dan jalankan Expired Write-Off.',
            ExpiryAlertTier::None => 'Masa berlaku aman.',
        };
    }

    /** @return Collection<int, User> */
    private function getAlertRecipients(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->role([UserRole::Admin->value, UserRole::Manager->value])
            ->get();
    }
}
