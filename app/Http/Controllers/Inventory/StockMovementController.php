<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\MovementType;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StockMovementController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim((string) $request->string('search'));
        $type = (string) $request->string('type', 'all');
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $movements = StockMovement::query()
            ->with([
                'product:id,sku,name,variant',
                'batch:id,batch_code,expired_date',
                'user:id,name',
            ])
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('notes', 'like', "%{$search}%")
                        ->orWhereHas('batch', fn (Builder $b) => $b->where('batch_code', 'like', "%{$search}%"))
                        ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                });
            })
            ->when(
                $type !== 'all' && MovementType::tryFrom($type) !== null,
                fn (Builder $q) => $q->where('type', $type),
            )
            ->when($dateFrom !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (StockMovement $m) => [
                'id' => $m->id,
                'created_at' => $m->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'product_id' => $m->product_id,
                'sku' => $m->product?->sku,
                'product_name' => $m->product?->name,
                'batch_code' => $m->batch?->batch_code,
                'type' => $m->type->value,
                'type_label' => $m->type->label(),
                'qty_change' => (int) $m->qty_change,
                'qty_before' => (int) $m->qty_before,
                'qty_after' => (int) $m->qty_after,
                'unit_cost' => (float) $m->unit_cost,
                'user_name' => $m->user?->name ?? 'Sistem',
                'notes' => $m->notes,
            ]);

        return Inertia::render('Inventory/Movements/Index', [
            'movements' => $movements,
            'movementTypes' => array_map(
                fn (MovementType $t) => ['value' => $t->value, 'label' => $t->label()],
                MovementType::cases(),
            ),
            'filters' => [
                'search' => $search,
                'type' => $type,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
}
