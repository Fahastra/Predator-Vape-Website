<?php

namespace App\Console\Commands;

use App\Services\ExpiryAlertService;
use Illuminate\Console\Command;

class CheckExpiringBatchesCommand extends Command
{
    protected $signature = 'inventory:check-expiring-batches';

    protected $description = 'Memindai batch produk mendekati kedaluwarsa (<= 6 bulan), menandai batch expired, dan mengirim notifikasi bertingkat ke Admin & Manager.';

    public function handle(ExpiryAlertService $expiryAlertService): int
    {
        $summary = $expiryAlertService->evaluateAll();

        $this->info(
            sprintf(
                'Pindai kedaluwarsa selesai — Batch dipindai: %d | Ditandai Expired: %d | Notifikasi dikirim: %d',
                $summary['scanned'],
                $summary['marked_expired'],
                $summary['notifications_sent'],
            ),
        );

        return self::SUCCESS;
    }
}
