<script setup lang="ts">
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { FileSpreadsheet, FileText } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import { formatCurrency } from '@/lib/utils';

const props = defineProps<{
    report: {
        period: { date_from: string; date_to: string };
        summary: {
            completed_count: number;
            voided_count: number;
            total_qty: number;
            total_amount: number;
            total_cogs?: number;
            gross_profit?: number;
        };
        rows: Array<{
            id: number;
            invoice_number: string;
            sale_date: string | null;
            customer_name: string;
            user_name: string;
            items_count: number;
            total_qty: number;
            total_amount: number;
            total_cogs?: number;
            gross_profit?: number;
            payment_status: string;
            status: 'completed' | 'voided';
            status_label: string;
        }>;
    };
    canViewProfit: boolean;
    customers: Array<{ id: number; code: string; name: string }>;
    filters: {
        date_from: string;
        date_to: string;
        customer_id: number | null;
        status: string;
    };
}>();

const state = reactive({
    date_from: props.filters.date_from,
    date_to: props.filters.date_to,
    customer_id: props.filters.customer_id ? String(props.filters.customer_id) : '',
    status: props.filters.status ?? 'completed',
});

const queryParams = computed(() => ({
    date_from: state.date_from || undefined,
    date_to: state.date_to || undefined,
    customer_id: state.customer_id || undefined,
    status: state.status || undefined,
}));

function applyFilter(): void {
    router.get(route('reports.sales'), queryParams.value, { preserveState: true, replace: true });
}
</script>

<template>
    <Head title="Laporan Penjualan" />

    <AppLayout title="Laporan Penjualan (Barang Keluar FEFO)">
        <!-- Filter & Export Bar -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6" @submit.prevent="applyFilter">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Dari Tanggal</label>
                    <input
                        v-model="state.date_from"
                        type="date"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Sampai Tanggal</label>
                    <input
                        v-model="state.date_to"
                        type="date"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Pelanggan</label>
                    <select
                        v-model="state.customer_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    >
                        <option value="">Semua Pelanggan</option>
                        <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Status</label>
                    <select
                        v-model="state.status"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    >
                        <option value="completed">Hanya Selesai</option>
                        <option value="all">Semua (Termasuk Void)</option>
                        <option value="voided">Hanya Void</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <Button type="submit" class="w-full">Terapkan Filter</Button>
                </div>
                <div class="flex items-end gap-2">
                    <a :href="route('reports.sales.pdf', queryParams)" target="_blank" rel="noopener" class="flex-1">
                        <Button variant="outline" class="w-full">
                            <FileText class="h-4 w-4 text-rose-600" />
                            <span>PDF</span>
                        </Button>
                    </a>
                    <a :href="route('reports.sales.excel', queryParams)" class="flex-1">
                        <Button variant="outline" class="w-full">
                            <FileSpreadsheet class="h-4 w-4 text-emerald-700" />
                            <span>Excel</span>
                        </Button>
                    </a>
                </div>
            </form>
        </div>

        <!-- KPI Ringkasan -->
        <div
            class="mt-5 grid grid-cols-1 gap-4"
            :class="canViewProfit ? 'sm:grid-cols-2 xl:grid-cols-5' : 'sm:grid-cols-3'"
        >
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase text-slate-500">Transaksi Selesai</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ report.summary.completed_count }} Inv</p>
                <p class="mt-1 text-xs text-slate-500">{{ report.summary.voided_count }} transaksi void</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase text-slate-500">Unit Terjual</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ report.summary.total_qty }} pcs</p>
                <p class="mt-1 text-xs text-slate-500">{{ report.period.date_from }} s.d. {{ report.period.date_to }}</p>
            </div>
            <div class="rounded-2xl border border-teal-200 bg-teal-50/70 p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase text-teal-700">Total Pendapatan (Omzet)</p>
                <p class="mt-2 text-2xl font-bold text-teal-800">{{ formatCurrency(report.summary.total_amount) }}</p>
            </div>
            <div v-if="canViewProfit" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase text-slate-500">Total HPP Aktual</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ formatCurrency(report.summary.total_cogs ?? 0) }}</p>
            </div>
            <div v-if="canViewProfit" class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase text-emerald-700">Total Laba Kotor</p>
                <p class="mt-2 text-2xl font-bold text-emerald-800">{{ formatCurrency(report.summary.gross_profit ?? 0) }}</p>
            </div>
        </div>

        <!-- Tabel -->
        <div class="mt-5 rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">No. Invoice</th>
                            <th class="px-5 py-3">Waktu (WIB)</th>
                            <th class="px-5 py-3">Pelanggan</th>
                            <th class="px-5 py-3">Kasir</th>
                            <th class="px-5 py-3 text-right">Qty</th>
                            <th class="px-5 py-3 text-right">Omzet</th>
                            <th v-if="canViewProfit" class="px-5 py-3 text-right">HPP Aktual</th>
                            <th v-if="canViewProfit" class="px-5 py-3 text-right">Laba Kotor</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="report.rows.length === 0">
                            <td :colspan="canViewProfit ? 9 : 7" class="px-5 py-12 text-center text-sm text-slate-500">
                                Tidak ada data penjualan pada rentang tanggal yang dipilih.
                            </td>
                        </tr>
                        <tr v-for="row in report.rows" :key="row.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('inventory.sales.show', row.id)"
                                    class="font-mono text-xs font-bold text-teal-700 hover:underline"
                                >
                                    {{ row.invoice_number }}
                                </Link>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600">{{ row.sale_date }}</td>
                            <td class="px-5 py-3.5 font-medium text-slate-900">{{ row.customer_name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ row.user_name }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-700">{{ row.total_qty }} pcs</td>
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
                                <Badge :variant="row.status === 'completed' ? 'default' : 'destructive'">
                                    {{ row.status_label }}
                                </Badge>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
