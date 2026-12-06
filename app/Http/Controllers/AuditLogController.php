<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('audit_logs.view'), 403);

        $search = trim((string) $request->string('search'));
        $logName = trim((string) $request->string('log_name'));
        $event = trim((string) $request->string('event'));
        $causerId = $request->integer('causer_id') ?: null;
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $logs = Activity::query()
            ->with('causer:id,name,email')
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('log_name', 'like', "%{$search}%")
                        ->orWhere('event', 'like', "%{$search}%");
                });
            })
            ->when($logName !== '', fn (Builder $q) => $q->where('log_name', $logName))
            ->when($event !== '', fn (Builder $q) => $q->where('event', $event))
            ->when($causerId, fn (Builder $q) => $q->where('causer_id', $causerId))
            ->when($dateFrom !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(function (Activity $log): array {
                $changes = $log->attribute_changes?->toArray() ?? [];
                $old = is_array($changes['old'] ?? null) ? $changes['old'] : [];
                $new = is_array($changes['attributes'] ?? null) ? $changes['attributes'] : [];

                $keys = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
                $diffRows = array_map(fn (string $key) => [
                    'field' => $key,
                    'old' => $this->stringifyValue($old[$key] ?? null),
                    'new' => $this->stringifyValue($new[$key] ?? null),
                ], $keys);

                $subjectShort = $log->subject_type
                    ? class_basename($log->subject_type)
                    : null;

                return [
                    'id' => $log->id,
                    'created_at' => $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i:s'),
                    'log_name' => $log->log_name ?? 'default',
                    'event' => $log->event ?? '-',
                    'description' => $log->description,
                    'causer_name' => $log->causer?->name ?? 'Sistem',
                    'causer_email' => $log->causer?->email ?? null,
                    'subject_label' => $subjectShort ? "{$subjectShort} #{$log->subject_id}" : '-',
                    'ip_address' => $log->getProperty('ip_address'),
                    'user_agent' => $log->getProperty('user_agent'),
                    'has_diff' => count($diffRows) > 0,
                    'diff' => $diffRows,
                ];
            });

        $logNames = Activity::query()
            ->select('log_name')
            ->whereNotNull('log_name')
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name')
            ->values()
            ->all();

        $events = Activity::query()
            ->select('event')
            ->whereNotNull('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event')
            ->values()
            ->all();

        return Inertia::render('Audit/Index', [
            'logs' => $logs,
            'logNames' => $logNames,
            'events' => $events,
            'users' => User::withTrashed()
                ->select(['id', 'name', 'email'])
                ->orderBy('name')
                ->get(),
            'filters' => [
                'search' => $search,
                'log_name' => $logName,
                'event' => $event,
                'causer_id' => $causerId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    private function stringifyValue(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Ya (true)' : 'Tidak (false)';
        }

        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return (string) $value;
    }
}
