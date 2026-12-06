<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeftRight,
    BarChart3,
    Bell,
    Boxes,
    Building2,
    CheckCircle2,
    ClipboardList,
    ClipboardPlus,
    ClockAlert,
    FileSpreadsheet,
    Layers,
    LayoutDashboard,
    LogOut,
    Menu,
    Package,
    Receipt,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    Store,
    Tag,
    Tags,
    TrendingUp,
    Users,
    X,
    XCircle,
} from 'lucide-vue-next';
import Badge from '@/components/ui/Badge.vue';
import { can } from '@/lib/utils';
import type { SharedPageProps } from '@/types';

defineProps<{
    title?: string;
}>();

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const alerts = computed(() => page.props.alerts);
const flash = computed(() => page.props.flash);
const sidebarOpen = ref(false);

const currentPath = computed(() => page.url.split('?')[0]);

const navGroups = computed(() => {
    const transaksiItems = [
        ...(can(user.value, 'sales.create')
            ? [{ name: 'Kasir Penjualan (FEFO)', href: '/inventaris/penjualan/kasir', routeName: 'inventory.sales.create', icon: ShoppingCart, exact: true }]
            : []),
        { name: 'Riwayat Penjualan', href: '/inventaris/penjualan', routeName: 'inventory.sales.index', icon: Receipt, exact: false, excludePrefix: '/inventaris/penjualan/kasir' },
        { name: 'Pembelian (Stock-In)', href: '/inventaris/pembelian', routeName: 'inventory.purchases.index', icon: ShoppingBag, exact: false },
    ];

    const laporanItems = [
        ...(can(user.value, 'reports.operational.view')
            ? [
                  { name: 'Laporan Pembelian', href: '/laporan/pembelian', routeName: 'reports.purchases', icon: FileSpreadsheet, exact: false },
                  { name: 'Laporan Penjualan', href: '/laporan/penjualan', routeName: 'reports.sales', icon: BarChart3, exact: false },
              ]
            : []),
        ...(can(user.value, 'reports.profit_loss.view')
            ? [{ name: 'Laporan Laba & Rugi', href: '/laporan/laba-rugi', routeName: 'reports.profit-loss', icon: TrendingUp, exact: false }]
            : []),
        ...(can(user.value, 'audit_logs.view')
            ? [{ name: 'Audit Trail', href: '/audit-trail', routeName: 'audit.index', icon: ShieldCheck, exact: false }]
            : []),
    ];

    return [
        {
            label: 'Ringkasan',
            items: [
                { name: 'Dashboard', href: '/dashboard', routeName: 'dashboard', icon: LayoutDashboard, exact: true },
            ],
        },
        {
            label: 'Transaksi & Kasir',
            items: transaksiItems,
        },
        {
            label: 'Inventaris & Batch',
            items: [
                { name: 'Monitoring Kedaluwarsa', href: '/inventaris/kedaluwarsa', routeName: 'inventory.expiry.index', icon: ClockAlert, exact: false },
                { name: 'Penyesuaian & Write-Off', href: '/inventaris/penyesuaian', routeName: 'inventory.adjustments.index', icon: ClipboardList, exact: false },
                { name: 'Saldo Awal Stok', href: '/inventaris/saldo-awal', routeName: 'inventory.initial-stock.index', icon: ClipboardPlus, exact: false },
                { name: 'Daftar Batch FEFO', href: '/inventaris/batch', routeName: 'inventory.batches.index', icon: Layers, exact: false },
                { name: 'Riwayat Mutasi Stok', href: '/inventaris/mutasi', routeName: 'inventory.movements.index', icon: ArrowLeftRight, exact: false },
            ],
        },
        {
            label: 'Laporan & Pengawasan',
            items: laporanItems,
        },
        {
            label: 'Master Data',
            items: [
                { name: 'Produk', href: '/master/produk', routeName: 'master.products.index', icon: Package, exact: false },
                { name: 'Kategori', href: '/master/kategori', routeName: 'master.categories.index', icon: Tags, exact: false },
                { name: 'Merek', href: '/master/merek', routeName: 'master.brands.index', icon: Tag, exact: false },
                { name: 'Supplier', href: '/master/supplier', routeName: 'master.suppliers.index', icon: Building2, exact: false },
                { name: 'Pelanggan', href: '/master/pelanggan', routeName: 'master.customers.index', icon: Users, exact: false },
            ],
        },
    ];
});

function isActive(item: { href: string; exact?: boolean; excludePrefix?: string }): boolean {
    if (item.excludePrefix && currentPath.value.startsWith(item.excludePrefix)) {
        return false;
    }

    if (item.exact) {
        return currentPath.value === item.href;
    }

    return currentPath.value === item.href || currentPath.value.startsWith(`${item.href}/`);
}

function logout(): void {
    router.post(route('logout'));
}
</script>

<template>
    <div class="min-h-screen bg-slate-50 lg:flex">
        <!-- Mobile backdrop -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"
            @click="sidebarOpen = false"
        />

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-slate-900 text-slate-200 transition-transform lg:static lg:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                <Link :href="route('dashboard')" class="flex items-center gap-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-500/20 text-teal-400 ring-1 ring-teal-500/30">
                        <Boxes class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-sm font-bold leading-tight tracking-tight text-white">Predator Vape Store</p>
                        <p class="text-[11px] font-medium text-teal-400">FEFO Inventory</p>
                    </div>
                </Link>
                <button class="rounded-lg p-1 text-slate-400 hover:text-white lg:hidden" @click="sidebarOpen = false">
                    <X class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
                <div v-for="group in navGroups" :key="group.label">
                    <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        {{ group.label }}
                    </p>
                    <ul class="space-y-1">
                        <li v-for="item in group.items" :key="item.routeName">
                            <Link
                                :href="route(item.routeName)"
                                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition"
                                :class="
                                    isActive(item)
                                        ? 'bg-teal-600 text-white shadow-xs'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                "
                                @click="sidebarOpen = false"
                            >
                                <component :is="item.icon" class="h-4 w-4 shrink-0" />
                                <span>{{ item.name }}</span>
                            </Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Portal Publik
                    </p>
                    <Link
                        :href="route('catalog.index')"
                        class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    >
                        <Store class="h-4 w-4 shrink-0 text-teal-400" />
                        <span>Katalog Pelanggan</span>
                    </Link>
                </div>
            </nav>

            <div class="border-t border-slate-800 p-4">
                <div class="mb-3 rounded-xl bg-slate-800/70 p-3">
                    <p class="truncate text-sm font-semibold text-white">{{ user?.name }}</p>
                    <p class="truncate text-xs text-slate-400">{{ user?.email }}</p>
                    <div class="mt-2">
                        <span
                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium"
                            :class="
                                user?.role === 'admin'
                                    ? 'bg-teal-500/20 text-teal-300'
                                    : 'bg-amber-500/20 text-amber-300'
                            "
                        >
                            {{ user?.role === 'manager' ? 'Manager (Read-Only)' : 'Admin Operasional' }}
                        </span>
                    </div>
                </div>
                <button
                    type="button"
                    class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-700 px-3 py-2 text-xs font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white cursor-pointer"
                    @click="logout"
                >
                    <LogOut class="h-3.5 w-3.5" />
                    <span>Keluar</span>
                </button>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur-sm sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                        @click="sidebarOpen = true"
                    >
                        <Menu class="h-5 w-5" />
                    </button>
                    <h1 v-if="title" class="text-base font-semibold text-slate-900 sm:text-lg">
                        {{ title }}
                    </h1>
                </div>

                <div class="flex items-center gap-2.5">
                    <Link
                        v-if="alerts"
                        :href="route('inventory.expiry.index')"
                        class="relative inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset transition"
                        :class="
                            alerts.expired_count > 0
                                ? 'bg-rose-50 text-rose-700 ring-rose-600/25 hover:bg-rose-100'
                                : alerts.total_attention_count > 0
                                  ? 'bg-amber-50 text-amber-800 ring-amber-600/25 hover:bg-amber-100'
                                  : 'bg-slate-100 text-slate-600 ring-slate-300 hover:bg-slate-200'
                        "
                    >
                        <Bell class="h-3.5 w-3.5" />
                        <span>
                            {{
                                alerts.total_attention_count > 0
                                    ? `${alerts.total_attention_count} Batch ≤ 6 Bln`
                                    : 'Kedaluwarsa Aman'
                            }}
                        </span>
                        <span
                            v-if="alerts.unread_notifications_count > 0"
                            class="ml-0.5 rounded-full bg-rose-600 px-1.5 py-0.2 text-[10px] font-bold text-white"
                        >
                            {{ alerts.unread_notifications_count }} baru
                        </span>
                    </Link>

                    <Badge v-if="user?.role === 'manager'" variant="warning">
                        Mode Pengawasan (Read-Only)
                    </Badge>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <!-- Flash notifications -->
                <div v-if="flash.success || flash.error || flash.warning" class="mb-5 space-y-2">
                    <div
                        v-if="flash.success"
                        class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                    >
                        <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{{ flash.success }}</span>
                    </div>
                    <div
                        v-if="flash.error"
                        class="flex items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
                    >
                        <XCircle class="h-4 w-4 shrink-0 text-rose-600" />
                        <span>{{ flash.error }}</span>
                    </div>
                    <div
                        v-if="flash.warning"
                        class="flex items-center gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
                    >
                        <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600" />
                        <span>{{ flash.warning }}</span>
                    </div>
                </div>

                <slot />
            </main>
        </div>
    </div>
</template>
