<?php

namespace App\Http\Middleware;

use App\Enums\BatchStatus;
use App\Enums\UserRole;
use App\Models\ProductBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();
        $role = $user?->primaryRole();
        $roleEnum = $role ? UserRole::tryFrom($role) : null;

        $expiryAlerts = null;
        if ($user && $user->can('notifications.expiry.view')) {
            $today = Carbon::today('Asia/Jakarta');
            $sixMonthsLater = $today->copy()->addDays(180);

            $expiringSoonCount = ProductBatch::query()
                ->where('status', BatchStatus::Active->value)
                ->where('qty_remaining', '>', 0)
                ->whereNotNull('expired_date')
                ->whereDate('expired_date', '>', $today->toDateString())
                ->whereDate('expired_date', '<=', $sixMonthsLater->toDateString())
                ->count();

            $expiredCount = ProductBatch::query()
                ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Expired->value])
                ->where('qty_remaining', '>', 0)
                ->whereNotNull('expired_date')
                ->whereDate('expired_date', '<=', $today->toDateString())
                ->count();

            $expiryAlerts = [
                'expiring_soon_count' => $expiringSoonCount,
                'expired_count' => $expiredCount,
                'total_attention_count' => $expiringSoonCount + $expiredCount,
                'unread_notifications_count' => $user->unreadNotifications()->count(),
            ];
        }

        return [
            ...parent::share($request),
            'appName' => config('app.name', 'Predator Vape Store'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $role,
                    'role_label' => $roleEnum?->label() ?? $role,
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                ] : null,
            ],
            'alerts' => $expiryAlerts,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
            ],
        ];
    }
}
