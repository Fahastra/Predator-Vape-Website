<script setup lang="ts">
import { computed, reactive } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Eye, Printer, Receipt, Search, ShoppingCart } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { can, formatCurrency } from '@/lib/utils';
import type { Paginated, SharedPageProps } from '@/types';

interface SaleRow {
    id: number;
    invoice_number: string;
    sale_date: string | null;
    customer_name: string;
    user_name: string | null;
    items_count: number;
    total_qty: number;
    total_amount: number;
    total_cogs?: number;
    gross_profit?: number;
    payment_status_label: string;
    status: 'completed' | 'voided';
    status_label: string;
}

const props = defineProps<{
    sales: Paginated<SaleRow>;
    canViewProfit: boolean;
    customers: Array<{ id: number; code: string; name: string }>;
    filters: {
        search: string;
        customer_id: number | null;
        status: string;
        date_from: string;
        date_to: string;
    };
}>();

const page = usePage<SharedPageProps>();
const canCreate = computed(() => can(page.props.auth.user, 'sales.create'));

const filterState = reactive({
    search: props.filters.search ?? '',
    customer_id: props.filters.customer_id ? String(props.filters.customer_id) : '',
    status: props.filters.status ?? 'all',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

function applyFilters(): void {
    router.get(
        route('inventory.sales.index'),
        {
            search: filterState.search || undefined,
            customer_id: filterState.customer_id || undefined,
            status: filterState.status !== 'all' ? filterState.status : undefined,
            date_from: filterState.date_from || undefined,
            date_to: filterState.date_to || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    filterState.search = '';
    filterState.customer_id = '';
    filterState.status = 'all';
    filterState.date_from = '';
    filterState.date_to = '';
    applyFilters();
}
</script>

<template>
    <Head title="Riwayat Penjualan FEFO" />

    <AppLayout title="Riwayat Transaksi Penjualan (Stock-Out FEFO)">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-5">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Daftar Penjualan Tunai (Paid)</h2>
                        <p class="text-xs text-slate-500">
                            Setiap transaksi memotong stok secara otomatis mengikuti urutan FEFO/FIFO dan menyimpan HPP aktual per batch.
                        </p>
                    </div>
                    <Link v-if="canCreate" :href="route('inventory.sales.create')">
                        <Button>
                            <ShoppingCart class="h-4 w-4" />
                            <span>Buka Kasir Penjualan</span>
                        </Button>
                    </Link>
                </div>

                <form class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-6" @submit.prevent="applyFilters">
                    <div class="relative lg:col-span-2">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="filterState.search"
                            type="search"
                            placeholder="Cari no. invoice atau nama pelanggan..."
                            class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>

                    <select
                        v-model="filterState.customer_id"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="">Semua Pelanggan</option>
                        <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>

                    <select
                        v-model="filterState.status"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Status</option>
                        <option value="completed">Selesai</option>
                        <option value="voided">Dibatalkan (Void)</option>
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

            <div v-if="sales.data.length === 0" class="px-6 py-16 text-center">
                <Receipt class="mx-auto h-10 w-10 text-slate-300" />
                <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada transaksi penjualan</p>
                <p class="mt-1 text-xs text-slate-500">Gunakan layar Kasir Penjualan FEFO untuk melayani pembelian pelanggan.</p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Invoice & Waktu</th>
                            <th class="px-5 py-3">Pelanggan & Kasir</th>
                            <th class="px-5 py-3 text-right">Item / Qty</th>
                            <th class="px-5 py-3 text-right">Total Omzet</th>
                            <th v-if="canViewProfit" class="px-5 py-3 text-right">HPP (COGS)</th>
                            <th v-if="canViewProfit" class="px-5 py-3 text-right">Laba Kotor</th>
                            <th class="px-5 py-3">Pembayaran</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in sales.data" :key="row.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('inventory.sales.show', row.id)"
                                    class="font-mono text-xs font-bold text-teal-700 hover:underline"
                                >
                                    {{ row.invoice_number }}
                                </Link>
                                <p class="text-xs text-slate-500">{{ row.sale_date }} WIB</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ row.customer_name }}</p>
                                <p class="text-xs text-slate-500">Kasir: {{ row.user_name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700">
                                {{ row.items_count }} produk · <span class="font-semibold">{{ row.total_qty }} pcs</span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">
                                {{ formatCurrency(row.total_amount) }}
                            </td>
                            <td v-if="canViewProfit" class="px-5 py-3.5 text-right text-slate-600">
                                {{ formatCurrency(row.total_cogs ?? 0) }}
                            </td>
                            <td v-if="canViewProfit" class="px-5 py-3.5 text-right font-semibold text-emerald-700">
                                {{ formatCurrency(row.gross_profit ?? 0) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <Badge variant="success">{{ row.payment_status_label }}</Badge>
                            </td>
                            <td class="px-5 py-3.5">
                                <Badge :variant="row.status === 'completed' ? 'default' : 'destructive'">
                                    {{ row.status_label }}
                                </Badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a :href="route('inventory.sales.receipt', row.id)" target="_blank" rel="noopener">
                                        <Button variant="ghost" size="icon" title="Cetak Struk PDF">
                                            <Printer class="h-4 w-4 text-slate-600" />
                                        </Button>
                                    </a>
                                    <Link :href="route('inventory.sales.show', row.id)">
                                        <Button variant="ghost" size="icon" title="Detail & Batch FEFO">
                                            <Eye class="h-4 w-4 text-teal-700" />
                                        </Button>
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="sales.links" :from="sales.from" :to="sales.to" :total="sales.total" />
        </div>
    </AppLayout>
</template>
