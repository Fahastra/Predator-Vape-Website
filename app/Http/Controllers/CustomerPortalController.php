<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerPortalController extends Controller
{
    public function profile(Request $request): Response
    {
        $user = $request->user();
        $customer = $user->customer;

        $recentSales = [];
        if ($customer) {
            $recentSales = Sale::query()
                ->with(['items.product:id,name,variant'])
                ->where('customer_id', $customer->id)
                ->where('status', TransactionStatus::Completed->value)
                ->latest('sale_date')
                ->limit(15)
                ->get()
                ->map(fn (Sale $sale) => [
                    'id' => $sale->id,
                    'invoice_number' => $sale->invoice_number,
                    'sale_date' => $sale->sale_date?->format('d M Y H:i'),
                    'total_amount' => (float) $sale->total_amount,
                    'payment_status' => $sale->payment_status->label(),
                    'items_count' => $sale->items->sum('qty'),
                ])
                ->all();
        }

        return Inertia::render('Customer/Profile', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $customer?->phone ?? $user->phone,
                'address' => $customer?->address,
                'code' => $customer?->code,
            ],
            'recentSales' => $recentSales,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user, $validated): void {
            $user->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
            ]);

            if ($user->customer) {
                $user->customer->update([
                    'name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'address' => $validated['address'] ?? null,
                ]);
            } else {
                $nextSeq = (int) (Customer::withTrashed()->max('id') ?? 0) + 1;
                Customer::create([
                    'user_id' => $user->id,
                    'code' => sprintf('CUST-%04d', $nextSeq),
                    'name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'email' => $user->email,
                    'address' => $validated['address'] ?? null,
                    'is_active' => true,
                ]);
            }
        });

        return back()->with('success', 'Profil pelanggan berhasil diperbarui.');
    }
}
