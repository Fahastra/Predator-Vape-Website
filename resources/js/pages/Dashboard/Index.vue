<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    ArrowUpRight,
    BarChart3,
    Boxes,
    Building2,
    Package,
    ShieldCheck,
    ShoppingBag,
    TrendingDown,
    TrendingUp,
    Users,
    Wallet,
} from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import { formatCurrency } from '@/lib/utils';
import type { SharedPageProps } from '@/types';

const props = defineProps<{
    canViewProfit: boolean;
    stats: {
        total_products: number;
        expiring_products: number;
        non_expiring_products: number;
        total_sellable_units: number;
        inventory_asset_value: number;
        total_suppliers: number;
        total_customers: number;
        low_stock_count: number;
    };
    monthlyMetrics: {
        period_label: string;
        monthly_sales_count: number;
        monthly_sales_qty: number;
        monthly_revenue: number;
        monthly_purchases_count: number;
        monthly_purchases_total: number;
        monthly_cogs?: number;
        monthly_gross_profit?: number;
        monthly_gross_margin?: number;
        monthly_stock_loss?: number;
        monthly_net_profit?: number;
    };
    dailyTrend: Array<{
        date: string;
        label: string;
        transactions: number;
        revenue: number;
        gross_profit?: number;
    }>;
    topProducts: Array<{
        product_id: number;
        sku: string;
        product_name: string;
        variant: string | null;
        qty_sold: number;
        revenue: number;
    }>;
    lowStockProducts: Array<{
        id: number;
        sku: string;
        name: string;
        variant: string | null;
        category: string | null;
        sellable_stock: number;
        min_stock_threshold: number;
    }>;
    expiringBatches: Array<{
        id: number;
        batch_code: string;
        product_id: number;
        product_name: string | null;
        product_variant: string | null;
        sku: string | null;
        qty_remaining: number;
        expired_date: string | null;
        days_left: number;
        is_expired: boolean;
        severity: 'expired' | '1_month' | '3_months' | '6_months';
    }>;
    recentActivities: Array<{
        id: number;
        log_name: string | null;
        event: string | null;
        description: string;
        causer_name: string;
        created_at: string | null;
    }>;
}>();

const page = usePage<SharedPageProps>();
const isManager = computed(() => page.props.auth.user?.role === 'manager');

const maxDailyRevenue = computed(() => {
    const max = Math.max(...props.dailyTrend.map((d) => d.revenue), 0);
    return max > 0 ? max : 1;
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :title="isManager ? 'Dashboard Eksekutif (Manager)' : 'Dashboard Operasional (Admin)'">
        <!-- Ringkasan Keuangan Bulan Berjalan (Manager Eksekutif) -->
        <div v-if="canViewProfit" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-teal-200 bg-gradient-to-br from-teal-700 to-teal-900 p-5 text-white shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-teal-100">
                        Omzet ({{ monthlyMetrics.period_label }})
                    </span>
                    <TrendingUp class="h-4 w-4 text-teal-200" />
                </div>
                <p class="mt-3 text-2xl font-bold">{{ formatCurrency(monthlyMetrics.monthly_revenue) }}</p>
                <p class="mt-1 text-xs text-teal-100/90">
                    {{ monthlyMetrics.monthly_sales_count }} transaksi · {{ monthlyMetrics.monthly_sales_qty }} pcs terjual
                </p>
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Laba Kotor &amp; Margin</span>
                    <div class="rounded-xl bg-emerald-50 p-2 text-emerald-700"><TrendingUp class="h-4 w-4" /></div>
                </div>
                <p class="mt-3 text-2xl font-bold text-emerald-700">
                    {{ formatCurrency(monthlyMetrics.monthly_gross_profit ?? 0) }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    HPP Aktual: {{ formatCurrency(monthlyMetrics.monthly_cogs ?? 0) }} (Margin {{ monthlyMetrics.monthly_gross_margin ?? 0 }}%)
                </p>
            </div>

            <div class="rounded-2xl border border-rose-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-rose-600">Kerugian Stok</span>
                    <div class="rounded-xl bg-rose-50 p-2 text-rose-600"><TrendingDown class="h-4 w-4" /></div>
                </div>
                <p class="mt-3 text-2xl font-bold text-rose-700">
                    {{ formatCurrency(monthlyMetrics.monthly_stock_loss ?? 0) }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Write-Off Expired, Rusak &amp; Defisit Opname</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-900 p-5 text-white shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-300">Laba Bersih Inventaris</span>
                    <Link :href="route('reports.profit-loss')" class="text-xs font-semibold text-teal-300 hover:underline">
                        Laporan →
                    </Link>
                </div>
                <p class="mt-3 text-2xl font-bold text-emerald-300">
                    {{ formatCurrency(monthlyMetrics.monthly_net_profit ?? 0) }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    Belanja PO bulan ini: {{ formatCurrency(monthlyMetrics.monthly_purchases_total) }}
                </p>
            </div>
        </div>

        <!-- Ringkasan Operasional Inventaris -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-if="!canViewProfit" class="rounded-2xl border border-teal-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Penjualan ({{ monthlyMetrics.period_label }})
                    </span>
                    <div class="rounded-xl bg-teal-50 p-2 text-teal-700"><TrendingUp class="h-4 w-4" /></div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900">{{ formatCurrency(monthlyMetrics.monthly_revenue) }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ monthlyMetrics.monthly_sales_count }} transaksi · {{ monthlyMetrics.monthly_sales_qty }} pcs
                </p>
            </div>

            <div v-if="!canViewProfit" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pembelian Bulan Ini</span>
                    <div class="rounded-xl bg-indigo-50 p-2 text-indigo-700"><ShoppingBag class="h-4 w-4" /></div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900">
                    {{ formatCurrency(monthlyMetrics.monthly_purchases_total) }}
                </p>
                <p class="mt-1 text-xs text-slate-500">{{ monthlyMetrics.monthly_purchases_count }} transaksi PO selesai</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Produk &amp; Stok Layak Jual</span>
                    <div class="rounded-xl bg-emerald-50 p-2 text-emerald-700"><Boxes class="h-4 w-4" /></div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900">{{ stats.total_sellable_units }} unit</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ stats.total_products }} produk ({{ stats.expiring_products }} FEFO · {{ stats.non_expiring_products }} FIFO)
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nilai Aset Stok Aktif</span>
                    <div class="rounded-xl bg-amber-50 p-2 text-amber-700"><Wallet class="h-4 w-4" /></div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900">{{ formatCurrency(stats.inventory_asset_value) }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ stats.low_stock_count }} produk stok menipis
                </p>
            </div>

            <div v-if="canViewProfit" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Belanja Pembelian</span>
                    <div class="rounded-xl bg-indigo-50 p-2 text-indigo-700"><Package class="h-4 w-4" /></div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900">
                    {{ formatCurrency(monthlyMetrics.monthly_purchases_total) }}
                </p>
                <p class="mt-1 text-xs text-slate-500">{{ monthlyMetrics.monthly_purchases_count }} PO selesai bulan ini</p>
            </div>

            <div v-if="canViewProfit" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Relasi Kontak</span>
                    <div class="rounded-xl bg-slate-100 p-2 text-slate-700"><Building2 class="h-4 w-4" /></div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900">
                    {{ stats.total_suppliers }} <span class="text-sm font-medium text-slate-500">Supplier</span>
                </p>
                <p class="mt-1 flex items-center gap-1 text-xs text-slate-500">
                    <Users class="h-3.5 w-3.5" /> {{ stats.total_customers }} Pelanggan aktif
                </p>
            </div>
        </div>

        <!-- Tren 7 Hari & Produk Terlaris -->
        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs xl:col-span-7">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                            <BarChart3 class="h-4 w-4 text-teal-700" />
                            <span>Tren Penjualan 7 Hari Terakhir</span>
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">Omzet penjualan selesai harian (zona waktu WIB).</p>
                    </div>
                    <Link :href="route('reports.sales')" class="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:underline">
                        <span>Lihat Laporan</span>
                        <ArrowUpRight class="h-3.5 w-3.5" />
                    </Link>
                </div>

                <div class="mt-6 grid h-48 grid-cols-7 items-end gap-2 sm:gap-4">
                    <div v-for="day in dailyTrend" :key="day.date" class="flex h-full flex-col items-center justify-end gap-1.5">
                        <span class="text-[10px] font-semibold text-slate-600">
                            {{ day.revenue > 0 ? `${Math.round(day.revenue / 1000)}rb` : '0' }}
                        </span>
                        <div class="flex h-32 w-full items-end justify-center rounded-lg bg-slate-100 p-1">
                            <div
                                class="w-full rounded-md bg-teal-600 transition-all"
                                :style="{ height: `${Math.max(day.revenue > 0 ? 8 : 0, Math.round((day.revenue / maxDailyRevenue) * 100))}%` }"
                                :title="`${day.label}: ${formatCurrency(day.revenue)} (${day.transactions} transaksi)`"
                            />
                        </div>
                        <span class="text-[11px] font-medium text-slate-500">{{ day.label }}</span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs xl:col-span-5">
                <h2 class="text-base font-bold text-slate-900">Produk Terlaris ({{ monthlyMetrics.period_label }})</h2>
                <p class="mt-0.5 text-xs text-slate-500">Berdasarkan jumlah unit terjual pada transaksi selesai.</p>

                <div v-if="topProducts.length === 0" class="mt-5 rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">
                    Belum ada transaksi penjualan pada bulan ini.
                </div>

                <ul v-else class="mt-4 divide-y divide-slate-100">
                    <li v-for="item in topProducts" :key="item.product_id" class="flex items-center justify-between py-2.5">
                        <div class="min-w-0 pr-3">
                            <Link
                                :href="route('master.products.show', item.product_id)"
                                class="block truncate text-sm font-semibold text-slate-900 hover:text-teal-700"
                            >
                                {{ item.product_name }}
                            </Link>
                            <p class="truncate text-xs text-slate-500">{{ item.sku }} · {{ formatCurrency(item.revenue) }}</p>
                        </div>
                        <Badge variant="default">{{ item.qty_sold }} pcs</Badge>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Monitoring Kedaluwarsa & Stok Menipis -->
        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs xl:col-span-7">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                            <AlertTriangle class="h-4 w-4 text-amber-600" />
                            <span>Peringatan Dini Kedaluwarsa (≤ 6 Bulan)</span>
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">Diurutkan dari tanggal kedaluwarsa terdekat (prioritas FEFO).</p>
                    </div>
                    <Link :href="route('inventory.expiry.index')" class="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:underline">
                        <span>Monitoring Penuh</span>
                        <ArrowUpRight class="h-3.5 w-3.5" />
                    </Link>
                </div>

                <div v-if="expiringBatches.length === 0" class="mt-5 rounded-xl bg-emerald-50 p-6 text-center text-sm text-emerald-700">
                    Semua batch aktif berada di luar ambang peringatan 6 bulan.
                </div>

                <div v-else class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-2.5 pr-4">Produk &amp; Batch</th>
                                <th class="py-2.5 pr-4">Sisa</th>
                                <th class="py-2.5 pr-4">Expired</th>
                                <th class="py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="batch in expiringBatches" :key="batch.id">
                                <td class="py-3 pr-4">
                                    <Link
                                        :href="route('master.products.show', batch.product_id)"
                                        class="font-semibold text-slate-900 hover:text-teal-700"
                                    >
                                        {{ batch.product_name }}
                                    </Link>
                                    <p class="font-mono text-xs text-slate-500">{{ batch.batch_code }}</p>
                                </td>
                                <td class="py-3 pr-4 font-semibold text-slate-800">{{ batch.qty_remaining }} pcs</td>
                                <td class="py-3 pr-4 text-slate-600">{{ batch.expired_date }}</td>
                                <td class="py-3">
                                    <Badge
                                        :variant="
                                            batch.severity === 'expired' || batch.severity === '1_month'
                                                ? 'destructive'
                                                : 'warning'
                                        "
                                    >
                                        {{ batch.is_expired ? 'Expired (Terblokir)' : `${batch.days_left} hari lagi` }}
                                    </Badge>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs xl:col-span-5">
                <h2 class="text-base font-bold text-slate-900">Stok Menipis</h2>
                <p class="mt-0.5 text-xs text-slate-500">Produk dengan stok layak jual ≤ batas minimum.</p>

                <div v-if="lowStockProducts.length === 0" class="mt-5 rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">
                    Seluruh produk berada di atas batas minimum stok.
                </div>

                <ul v-else class="mt-4 divide-y divide-slate-100">
                    <li v-for="item in lowStockProducts" :key="item.id" class="flex items-center justify-between py-3">
                        <div class="min-w-0 pr-3">
                            <Link
                                :href="route('master.products.show', item.id)"
                                class="block truncate text-sm font-semibold text-slate-900 hover:text-teal-700"
                            >
                                {{ item.name }}
                            </Link>
                            <p class="truncate text-xs text-slate-500">{{ item.sku }} · {{ item.category }}</p>
                        </div>
                        <Badge :variant="item.sellable_stock === 0 ? 'destructive' : 'warning'">
                            {{ item.sellable_stock }} / min {{ item.min_stock_threshold }}
                        </Badge>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Manager-Only Recent Audit Activity -->
        <div v-if="isManager" class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                        <ShieldCheck class="h-4 w-4 text-teal-700" />
                        <span>Ringkasan Audit Trail Terbaru (Khusus Manager)</span>
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">Rekam jejak aktivitas terbaru pada sistem (append-only).</p>
                </div>
                <Link :href="route('audit.index')" class="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:underline">
                    <Activity class="h-3.5 w-3.5" />
                    <span>Buka Audit Trail Lengkap</span>
                </Link>
            </div>

            <div v-if="recentActivities.length === 0" class="mt-4 text-sm text-slate-500">
                Belum ada catatan aktivitas.
            </div>

            <div v-else class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-2 pr-4">Waktu (WIB)</th>
                            <th class="py-2 pr-4">Pengguna</th>
                            <th class="py-2 pr-4">Modul</th>
                            <th class="py-2 pr-4">Aksi</th>
                            <th class="py-2">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="act in recentActivities" :key="act.id">
                            <td class="whitespace-nowrap py-2.5 pr-4 text-xs text-slate-500">{{ act.created_at }}</td>
                            <td class="whitespace-nowrap py-2.5 pr-4 font-medium text-slate-800">{{ act.causer_name }}</td>
                            <td class="whitespace-nowrap py-2.5 pr-4">
                                <Badge variant="secondary">{{ act.log_name ?? 'default' }}</Badge>
                            </td>
                            <td class="whitespace-nowrap py-2.5 pr-4">
                                <Badge variant="outline">{{ act.event ?? '-' }}</Badge>
                            </td>
                            <td class="py-2.5 text-slate-700">{{ act.description }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
