<script setup lang="ts">
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { FileSpreadsheet, FileText, ShieldCheck } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import { formatCurrency } from '@/lib/utils';

const props = defineProps<{
    report: {
        period: { date_from: string; date_to: string };
        summary: {
            transactions_count: number;
            total_revenue: number;
            total_cogs: number;
            gross_profit: number;
            gross_margin_percent: number;
            loss_expired_write_off: number;
            loss_damaged: number;
            loss_opname_deficit: number;
            total_stock_loss: number;
            net_operating_profit: number;
            net_margin_percent: number;
        };
        product_breakdown: Array<{
            product_id: number;
            sku: string;
            product_name: string;
            variant: string | null;
            qty_sold: number;
            revenue: number;
            cogs: number;
            gross_profit: number;
            margin_percent: number;
        }>;
        loss_events: Array<{
            id: number;
            adjustment_number: string;
            date: string | null;
            reason_type: string;
            reason_label: string;
            product_name: string;
            sku: string;
            batch_code: string;
            qty_adjusted: number;
            loss_amount: number;
            user_name: string;
            notes: string;
        }>;
    };
    filters: {
        date_from: string;
        date_to: string;
    };
}>();

const state = reactive({
    date_from: props.filters.date_from,
    date_to: props.filters.date_to,
});

const queryParams = computed(() => ({
    date_from: state.date_from || undefined,
    date_to: state.date_to || undefined,
}));

function applyFilter(): void {
    router.get(route('reports.profit-loss'), queryParams.value, { preserveState: true, replace: true });
}
</script>

<template>
    <Head title="Laporan Laba & Rugi" />

    <AppLayout title="Laporan Laba & Rugi — Actual Batch Costing (Khusus Manager)">
        <!-- Filter & Export -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="mb-3 flex items-center gap-2">
                <Badge variant="default">
                    <ShieldCheck class="h-3.5 w-3.5" />
                    Akses Terbatas Khusus Manager
                </Badge>
                <span class="text-xs text-slate-500">
                    HPP dihitung eksak dari modal historis tiap batch FEFO/FIFO yang terpotong (tanpa diskon).
                </span>
            </div>

            <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="applyFilter">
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
                <div class="flex items-end">
                    <Button type="submit" class="w-full">Hitung Periode</Button>
                </div>
                <div class="flex items-end">
                    <a :href="route('reports.profit-loss.pdf', queryParams)" target="_blank" rel="noopener" class="w-full">
                        <Button variant="outline" class="w-full">
                            <FileText class="h-4 w-4 text-rose-600" />
                            <span>Cetak / Export PDF</span>
                        </Button>
                    </a>
                </div>
                <div class="flex items-end">
                    <a :href="route('reports.profit-loss.excel', queryParams)" class="w-full">
                        <Button variant="outline" class="w-full">
                            <FileSpreadsheet class="h-4 w-4 text-emerald-700" />
                            <span>Export Excel (.xlsx)</span>
                        </Button>
                    </a>
                </div>
            </form>
        </div>

        <!-- Ikhtisar Formal Laba & Rugi -->
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">
                Ikhtisar Laba &amp; Rugi ({{ report.period.date_from }} s.d. {{ report.period.date_to }})
            </h2>

            <div class="mt-4 divide-y divide-slate-100 text-sm">
                <div class="flex items-center justify-between py-3">
                    <div>
                        <p class="font-medium text-slate-800">Total Pendapatan Penjualan (Revenue)</p>
                        <p class="text-xs text-slate-500">
                            Dari {{ report.summary.transactions_count }} transaksi penjualan berstatus Selesai (Paid)
                        </p>
                    </div>
                    <span class="text-base font-bold text-slate-900">
                        {{ formatCurrency(report.summary.total_revenue) }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-3">
                    <div>
                        <p class="font-medium text-slate-800">Harga Pokok Penjualan / HPP Aktual (COGS)</p>
                        <p class="text-xs text-slate-500">Agregasi aktual dari `sale_item_batches` (modal per batch)</p>
                    </div>
                    <span class="text-base font-semibold text-rose-600">
                        ({{ formatCurrency(report.summary.total_cogs) }})
                    </span>
                </div>

                <div class="flex items-center justify-between rounded-xl bg-emerald-50/80 px-4 py-3.5">
                    <div>
                        <p class="font-bold text-emerald-900">Laba Kotor (Gross Profit)</p>
                        <p class="text-xs text-emerald-700">
                            Margin Laba Kotor: <strong>{{ report.summary.gross_margin_percent }}%</strong>
                        </p>
                    </div>
                    <span class="text-xl font-bold text-emerald-800">
                        {{ formatCurrency(report.summary.gross_profit) }}
                    </span>
                </div>

                <div class="space-y-1.5 py-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Beban Kerugian Stok (Stock Loss)
                    </p>
                    <div class="flex items-center justify-between pl-4 text-xs text-slate-600">
                        <span>Pemusnahan Kedaluwarsa (Expired Write-Off)</span>
                        <span class="font-medium text-rose-600">({{ formatCurrency(report.summary.loss_expired_write_off) }})</span>
                    </div>
                    <div class="flex items-center justify-between pl-4 text-xs text-slate-600">
                        <span>Barang Rusak / Bocor (Damaged)</span>
                        <span class="font-medium text-rose-600">({{ formatCurrency(report.summary.loss_damaged) }})</span>
                    </div>
                    <div class="flex items-center justify-between pl-4 text-xs text-slate-600">
                        <span>Selisih Kurang Stock Opname (Opname Deficit)</span>
                        <span class="font-medium text-rose-600">({{ formatCurrency(report.summary.loss_opname_deficit) }})</span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 font-semibold text-rose-700">
                        <span>Total Kerugian Stok</span>
                        <span>({{ formatCurrency(report.summary.total_stock_loss) }})</span>
                    </div>
                </div>

                <div class="mt-2 flex items-center justify-between rounded-xl bg-slate-900 px-5 py-4 text-white">
                    <div>
                        <p class="text-sm font-bold">LABA BERSIH OPERASIONAL INVENTARIS</p>
                        <p class="text-xs text-slate-300">
                            Margin Bersih: <strong>{{ report.summary.net_margin_percent }}%</strong>
                        </p>
                    </div>
                    <span
                        class="text-2xl font-bold"
                        :class="report.summary.net_operating_profit >= 0 ? 'text-emerald-300' : 'text-rose-300'"
                    >
                        {{ formatCurrency(report.summary.net_operating_profit) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Profitabilitas per Produk -->
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Rincian Profitabilitas per Produk</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Produk</th>
                            <th class="px-5 py-3 text-right">Qty Terjual</th>
                            <th class="px-5 py-3 text-right">Pendapatan</th>
                            <th class="px-5 py-3 text-right">HPP Aktual</th>
                            <th class="px-5 py-3 text-right">Laba Kotor</th>
                            <th class="px-5 py-3 text-right">Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="report.product_breakdown.length === 0">
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">
                                Belum ada transaksi penjualan selesai pada periode ini.
                            </td>
                        </tr>
                        <tr v-for="item in report.product_breakdown" :key="item.product_id">
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('master.products.show', item.product_id)"
                                    class="font-semibold text-slate-900 hover:text-teal-700"
                                >
                                    {{ item.product_name }}
                                </Link>
                                <p class="text-xs text-slate-500">
                                    <span class="font-mono">{{ item.sku }}</span>
                                    <span v-if="item.variant"> · {{ item.variant }}</span>
                                </p>
                            </td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-700">{{ item.qty_sold }} pcs</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">{{ formatCurrency(item.revenue) }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-600">{{ formatCurrency(item.cogs) }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-emerald-700">
                                {{ formatCurrency(item.gross_profit) }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <Badge :variant="item.margin_percent >= 20 ? 'success' : 'warning'">
                                    {{ item.margin_percent }}%
                                </Badge>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Rincian Kerugian Stok -->
        <div v-if="report.loss_events.length > 0" class="mt-6 rounded-2xl border border-rose-200 bg-white shadow-xs">
            <div class="border-b border-rose-100 px-6 py-4">
                <h2 class="text-base font-bold text-rose-800">Rincian Kejadian Kerugian Stok (Write-Off / Rusak / Defisit)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-rose-50/50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th class="px-5 py-3">No. ADJ &amp; Waktu</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Produk &amp; Batch</th>
                            <th class="px-5 py-3 text-right">Qty</th>
                            <th class="px-5 py-3 text-right">Kerugian Modal</th>
                            <th class="px-5 py-3">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="ev in report.loss_events" :key="ev.id">
                            <td class="whitespace-nowrap px-5 py-3">
                                <p class="font-mono text-xs font-bold text-slate-800">{{ ev.adjustment_number }}</p>
                                <p class="text-xs text-slate-500">{{ ev.date }} WIB</p>
                            </td>
                            <td class="px-5 py-3">
                                <Badge variant="destructive">{{ ev.reason_label }}</Badge>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900">{{ ev.product_name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ ev.batch_code }}</p>
                            </td>
                            <td class="px-5 py-3 text-right font-bold text-rose-600">{{ ev.qty_adjusted }}</td>
                            <td class="px-5 py-3 text-right font-bold text-rose-700">{{ formatCurrency(ev.loss_amount) }}</td>
                            <td class="max-w-xs truncate px-5 py-3 text-xs text-slate-600">{{ ev.notes }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
