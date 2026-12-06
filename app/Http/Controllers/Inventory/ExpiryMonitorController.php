<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\BatchStatus;
use App\Http\Controllers\Controller;
use App\Models\ProductBatch;
use App\Services\ExpiryAlertService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ExpiryMonitorController extends Controller
{
    public function __construct(
        private readonly ExpiryAlertService $expiryAlertService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->can('notifications.expiry.view'), 403);

        $tierFilter = (string) $request->string('tier', 'all');
        $search = trim((string) $request->string('search'));

        $todayWib = Carbon::today('Asia/Jakarta');
        $sixMonthsLater = $todayWib->copy()->addDays(180);

        $allHorizonBatches = ProductBatch::query()
            ->with(['product:id,sku,name,variant,category_id', 'product.category:id,name'])
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Expired->value])
            ->where('qty_remaining', '>', 0)
            ->whereNotNull('expired_date')
            ->whereDate('expired_date', '<=', $sixMonthsLater->toDateString())
            ->orderBy('expired_date')
            ->orderBy('id')
            ->get();

        $tierCounts = [
            'expired' => 0,
            '1_month' => 0,
            '3_months' => 0,
            '6_months' => 0,
            'total_at_risk_value' => 0.0,
            'expired_value' => 0.0,
        ];

        foreach ($allHorizonBatches as $batch) {
            $daysLeft = (int) $todayWib->diffInDays($batch->expired_date, false);
            $tier = $this->expiryAlertService->resolveTier($daysLeft)->value;
            if (isset($tierCounts[$tier])) {
                $tierCounts[$tier]++;
            }

            $value = round((int) $batch->qty_remaining * (float) $batch->unit_cost, 2);
            $tierCounts['total_at_risk_value'] = round($tierCounts['total_at_risk_value'] + $value, 2);
            if ($tier === 'expired') {
                $tierCounts['expired_value'] = round($tierCounts['expired_value'] + $value, 2);
            }
        }

        $batchesQuery = ProductBatch::query()
            ->with(['product:id,sku,name,variant,category_id', 'product.category:id,name'])
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Expired->value])
            ->where('qty_remaining', '>', 0)
            ->whereNotNull('expired_date')
            ->whereDate('expired_date', '<=', $sixMonthsLater->toDateString())
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('batch_code', 'like', "%{$search}%")
                        ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                });
            })
            ->when($tierFilter === 'expired', fn (Builder $q) => $q->whereDate('expired_date', '<=', $todayWib->toDateString()))
            ->when(
                $tierFilter === '1_month',
                fn (Builder $q) => $q->whereDate('expired_date', '>', $todayWib->toDateString())
                    ->whereDate('expired_date', '<=', $todayWib->copy()->addDays(30)->toDateString()),
            )
            ->when(
                $tierFilter === '3_months',
                fn (Builder $q) => $q->whereDate('expired_date', '>', $todayWib->copy()->addDays(30)->toDateString())
                    ->whereDate('expired_date', '<=', $todayWib->copy()->addDays(90)->toDateString()),
            )
            ->when(
                $tierFilter === '6_months',
                fn (Builder $q) => $q->whereDate('expired_date', '>', $todayWib->copy()->addDays(90)->toDateString())
                    ->whereDate('expired_date', '<=', $sixMonthsLater->toDateString()),
            )
            ->orderBy('expired_date')
            ->orderBy('id');

        $batches = $batchesQuery
            ->paginate(15)
            ->withQueryString()
            ->through(function (ProductBatch $batch) use ($todayWib): array {
                $daysLeft = (int) $todayWib->diffInDays($batch->expired_date, false);
                $tier = $this->expiryAlertService->resolveTier($daysLeft);

                return [
                    'id' => $batch->id,
                    'batch_code' => $batch->batch_code,
                    'product_id' => $batch->product_id,
                    'sku' => $batch->product?->sku,
                    'product_name' => $batch->product?->name,
                    'variant' => $batch->product?->variant,
                    'category_name' => $batch->product?->category?->name,
                    'expired_date' => $batch->expired_date?->format('d M Y'),
                    'days_left' => $daysLeft,
                    'qty_remaining' => (int) $batch->qty_remaining,
                    'unit_cost' => (float) $batch->unit_cost,
                    'at_risk_value' => round((int) $batch->qty_remaining * (float) $batch->unit_cost, 2),
                    'status' => $batch->status->value,
                    'status_label' => $batch->status->label(),
                    'tier' => $tier->value,
                    'tier_label' => $tier->label(),
                    'recommendation' => $this->expiryAlertService->recommendationForTier($tier),
                    'can_write_off' => $daysLeft <= 0 || $batch->status === BatchStatus::Expired,
                ];
            });

        $notifications = $user->notifications()
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'title' => (string) ($n->data['title'] ?? 'Peringatan Kedaluwarsa'),
                'message' => (string) ($n->data['message'] ?? ''),
                'batch_code' => $n->data['batch_code'] ?? null,
                'product_id' => $n->data['product_id'] ?? null,
                'tier' => $n->data['tier'] ?? '6_months',
                'is_expired' => (bool) ($n->data['is_expired'] ?? false),
                'read_at' => $n->read_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'is_read' => $n->read_at !== null,
                'created_at' => $n->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
            ])
            ->all();

        return Inertia::render('Inventory/Expiry/Index', [
            'batches' => $batches,
            'summary' => $tierCounts,
            'notifications' => $notifications,
            'filters' => [
                'tier' => $tierFilter,
                'search' => $search,
            ],
        ]);
    }

    public function scan(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('adjustments.create'), 403);

        $summary = $this->expiryAlertService->evaluateAll();

        return back()->with(
            'success',
            "Pindai kedaluwarsa selesai — {$summary['scanned']} batch diperiksa, {$summary['marked_expired']} ditandai Expired, {$summary['notifications_sent']} notifikasi dikirim.",
        );
    }

    public function markNotificationRead(Request $request, string $notificationId): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.expiry.view'), 403);

        $notification = $request->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->markAsRead();

        return back();
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('notifications.expiry.view'), 403);

        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Seluruh notifikasi kedaluwarsa ditandai sudah dibaca.');
    }
}
