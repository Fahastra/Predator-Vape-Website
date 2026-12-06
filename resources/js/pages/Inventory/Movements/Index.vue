<script setup lang="ts">
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { formatCurrency } from '@/lib/utils';
import type { Paginated } from '@/types';

interface MovementRow {
    id: number;
    created_at: string | null;
    product_id: number;
    sku: string | null;
    product_name: string | null;
    batch_code: string | null;
    type: string;
    type_label: string;
    qty_change: number;
    qty_before: number;
    qty_after: number;
    unit_cost: number;
    user_name: string;
    notes: string | null;
}

const props = defineProps<{
    movements: Paginated<MovementRow>;
    movementTypes: Array<{ value: string; label: string }>;
    filters: {
        search: string;
        type: string;
        date_from: string;
        date_to: string;
    };
}>();

const filterState = reactive({
    search: props.filters.search ?? '',
    type: props.filters.type ?? 'all',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

function applyFilters(): void {
    router.get(
        route('inventory.movements.index'),
        {
            search: filterState.search || undefined,
            type: filterState.type !== 'all' ? filterState.type : undefined,
            date_from: filterState.date_from || undefined,
            date_to: filterState.date_to || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    filterState.search = '';
    filterState.type = 'all';
    filterState.date_from = '';
    filterState.date_to = '';
    applyFilters();
}
</script>

<template>
    <Head title="Riwayat Mutasi Stok" />

    <AppLayout title="Riwayat Mutasi Stok (Immutable Stock Ledger)">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 p-5">
                <form class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="applyFilters">
                    <div class="relative lg:col-span-2">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="filterState.search"
                            type="search"
                            placeholder="Cari produk, SKU, kode batch, catatan..."
                            class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>

                    <select
                        v-model="filterState.type"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Tipe Mutasi</option>
                        <option v-for="t in movementTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                    </select>

                    <input
                        v-model="filterState.date_from"
                        type="date"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    />

                    <div class="flex gap-2">
                        <input
                            v-model="filterState.date_to"
                            type="date"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                            @change="applyFilters"
                        />
                        <Button variant="outline" @click="resetFilters">Reset</Button>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Waktu (WIB)</th>
                            <th class="px-5 py-3">Produk & Batch</th>
                            <th class="px-5 py-3">Tipe Mutasi</th>
                            <th class="px-5 py-3 text-right">Perubahan</th>
                            <th class="px-5 py-3 text-right">Stok Batch</th>
                            <th class="px-5 py-3 text-right">Modal</th>
                            <th class="px-5 py-3">Petugas & Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="m in movements.data" :key="m.id" class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">{{ m.created_at }}</td>
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('master.products.show', m.product_id)"
                                    class="font-semibold text-slate-900 hover:text-teal-700"
                                >
                                    {{ m.product_name }}
                                </Link>
                                <p class="font-mono text-xs text-slate-500">{{ m.batch_code }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <Badge :variant="m.qty_change > 0 ? 'success' : 'warning'">
                                    {{ m.type_label }}
                                </Badge>
                            </td>
                            <td
                                class="px-5 py-3.5 text-right font-bold"
                                :class="m.qty_change > 0 ? 'text-emerald-700' : 'text-rose-600'"
                            >
                                {{ m.qty_change > 0 ? `+${m.qty_change}` : m.qty_change }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-mono text-xs text-slate-700">
                                {{ m.qty_before }} → <span class="font-bold text-slate-900">{{ m.qty_after }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700">{{ formatCurrency(m.unit_cost) }}</td>
                            <td class="max-w-xs px-5 py-3.5">
                                <p class="text-xs font-medium text-slate-800">{{ m.user_name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ m.notes || '—' }}</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                :links="movements.links"
                :from="movements.from"
                :to="movements.to"
                :total="movements.total"
            />
        </div>
    </AppLayout>
</template>
