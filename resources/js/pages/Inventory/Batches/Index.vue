<script setup lang="ts">
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { formatCurrency } from '@/lib/utils';
import type { Paginated } from '@/types';

interface BatchRow {
    id: number;
    batch_code: string;
    product_id: number;
    sku: string | null;
    product_name: string | null;
    variant: string | null;
    category_name: string | null;
    has_expiry: boolean;
    source: string;
    expired_date: string | null;
    days_left: number | null;
    qty_initial: number;
    qty_remaining: number;
    unit_cost: number;
    stock_value: number;
    received_at: string | null;
    status: string;
    status_label: string;
}

const props = defineProps<{
    batches: Paginated<BatchRow>;
    filters: {
        search: string;
        status: string;
        expiry_scope: string;
    };
}>();

const filterState = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'active',
    expiry_scope: props.filters.expiry_scope ?? 'all',
});

function applyFilters(): void {
    router.get(
        route('inventory.batches.index'),
        {
            search: filterState.search || undefined,
            status: filterState.status,
            expiry_scope: filterState.expiry_scope !== 'all' ? filterState.expiry_scope : undefined,
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="Daftar Batch FEFO" />

    <AppLayout title="Daftar Batch Stok (Urutan FEFO)">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 p-5">
                <form class="grid grid-cols-1 gap-2.5 sm:grid-cols-3" @submit.prevent="applyFilters">
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="filterState.search"
                            type="search"
                            placeholder="Cari kode batch, produk, atau SKU..."
                            class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>

                    <select
                        v-model="filterState.status"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Status Batch</option>
                        <option value="active">Aktif</option>
                        <option value="expired">Kedaluwarsa</option>
                        <option value="depleted">Habis Terjual</option>
                        <option value="written_off">Dimusnahkan (Write-Off)</option>
                        <option value="voided">Dibatalkan (Void)</option>
                    </select>

                    <select
                        v-model="filterState.expiry_scope"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Horizon Kedaluwarsa</option>
                        <option value="expiring_6m">Akan Expired ≤ 6 Bulan</option>
                        <option value="expired">Sudah Kedaluwarsa (≤ Hari Ini)</option>
                        <option value="non_expiring">Non-Expired (FIFO)</option>
                    </select>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode Batch & Sumber</th>
                            <th class="px-5 py-3">Produk</th>
                            <th class="px-5 py-3">Kedaluwarsa (FEFO)</th>
                            <th class="px-5 py-3 text-right">Sisa / Awal</th>
                            <th class="px-5 py-3 text-right">Modal (Unit Cost)</th>
                            <th class="px-5 py-3 text-right">Nilai Sisa</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="b in batches.data" :key="b.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-mono text-xs font-bold text-slate-900">{{ b.batch_code }}</p>
                                <p class="text-xs text-slate-500">{{ b.source }} · {{ b.received_at }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('master.products.show', b.product_id)"
                                    class="font-semibold text-slate-900 hover:text-teal-700"
                                >
                                    {{ b.product_name }}
                                </Link>
                                <p class="text-xs text-slate-500">{{ b.sku }} · {{ b.category_name }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <template v-if="b.expired_date">
                                    <p class="font-medium text-slate-800">{{ b.expired_date }}</p>
                                    <Badge
                                        v-if="b.days_left !== null"
                                        :variant="
                                            b.days_left <= 0 || b.days_left <= 30
                                                ? 'destructive'
                                                : b.days_left <= 180
                                                  ? 'warning'
                                                  : 'secondary'
                                        "
                                    >
                                        {{ b.days_left <= 0 ? 'Expired' : `${b.days_left} hari lagi` }}
                                    </Badge>
                                </template>
                                <span v-else class="text-xs text-slate-400">Non-Expired (FIFO)</span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">
                                {{ b.qty_remaining }} / {{ b.qty_initial }}
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700">{{ formatCurrency(b.unit_cost) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">
                                {{ formatCurrency(b.stock_value) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <Badge
                                    :variant="
                                        b.status === 'active'
                                            ? 'success'
                                            : b.status === 'expired' || b.status === 'written_off' || b.status === 'voided'
                                              ? 'destructive'
                                              : 'secondary'
                                    "
                                >
                                    {{ b.status_label }}
                                </Badge>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="batches.links" :from="batches.from" :to="batches.to" :total="batches.total" />
        </div>
    </AppLayout>
</template>
