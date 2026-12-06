<script setup lang="ts">
import { computed, reactive } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Eye, Plus, Search, ShoppingBag } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { can, formatCurrency } from '@/lib/utils';
import type { Paginated, SharedPageProps } from '@/types';

interface PurchaseRow {
    id: number;
    invoice_number: string;
    supplier_invoice_ref: string | null;
    purchase_date: string | null;
    supplier_name: string | null;
    user_name: string | null;
    items_count: number;
    total_qty: number;
    total_amount: number;
    payment_method: string;
    payment_status: string;
    payment_status_label: string;
    status: 'completed' | 'voided';
    status_label: string;
}

const props = defineProps<{
    purchases: Paginated<PurchaseRow>;
    suppliers: Array<{ id: number; code: string; name: string }>;
    filters: {
        search: string;
        supplier_id: number | null;
        status: string;
        date_from: string;
        date_to: string;
    };
}>();

const page = usePage<SharedPageProps>();
const canCreate = computed(() => can(page.props.auth.user, 'purchases.create'));

const filterState = reactive({
    search: props.filters.search ?? '',
    supplier_id: props.filters.supplier_id ? String(props.filters.supplier_id) : '',
    status: props.filters.status ?? 'all',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

function applyFilters(): void {
    router.get(
        route('inventory.purchases.index'),
        {
            search: filterState.search || undefined,
            supplier_id: filterState.supplier_id || undefined,
            status: filterState.status !== 'all' ? filterState.status : undefined,
            date_from: filterState.date_from || undefined,
            date_to: filterState.date_to || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    filterState.search = '';
    filterState.supplier_id = '';
    filterState.status = 'all';
    filterState.date_from = '';
    filterState.date_to = '';
    applyFilters();
}
</script>

<template>
    <Head title="Transaksi Pembelian (Stock-In)" />

    <AppLayout title="Transaksi Pembelian (Barang Masuk / Stock-In)">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-5">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Daftar Pembelian dari Supplier</h2>
                        <p class="text-xs text-slate-500">
                            Setiap item pembelian otomatis membentuk batch stok FEFO/FIFO berstatus pembayaran tunai Paid.
                        </p>
                    </div>
                    <Link v-if="canCreate" :href="route('inventory.purchases.create')">
                        <Button>
                            <Plus class="h-4 w-4" />
                            <span>Catat Pembelian Baru</span>
                        </Button>
                    </Link>
                </div>

                <form class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-6" @submit.prevent="applyFilters">
                    <div class="relative lg:col-span-2">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="filterState.search"
                            type="search"
                            placeholder="Cari no. PO, ref faktur, supplier..."
                            class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>

                    <select
                        v-model="filterState.supplier_id"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="">Semua Supplier</option>
                        <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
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

            <div v-if="purchases.data.length === 0" class="px-6 py-16 text-center">
                <ShoppingBag class="mx-auto h-10 w-10 text-slate-300" />
                <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada transaksi pembelian</p>
                <p class="mt-1 text-xs text-slate-500">Catat kedatangan barang dari supplier untuk membentuk batch stok otomatis.</p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">No. PO & Ref</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Supplier</th>
                            <th class="px-5 py-3 text-right">Item / Qty</th>
                            <th class="px-5 py-3 text-right">Total Pembelian</th>
                            <th class="px-5 py-3">Pembayaran</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in purchases.data" :key="row.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('inventory.purchases.show', row.id)"
                                    class="font-mono text-xs font-bold text-teal-700 hover:underline"
                                >
                                    {{ row.invoice_number }}
                                </Link>
                                <p v-if="row.supplier_invoice_ref" class="text-xs text-slate-500">
                                    Ref: {{ row.supplier_invoice_ref }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-700">{{ row.purchase_date }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ row.supplier_name }}</p>
                                <p class="text-xs text-slate-500">Petugas: {{ row.user_name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700">
                                {{ row.items_count }} baris · <span class="font-semibold">{{ row.total_qty }} pcs</span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">
                                {{ formatCurrency(row.total_amount) }}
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
                                <Link :href="route('inventory.purchases.show', row.id)">
                                    <Button variant="ghost" size="icon">
                                        <Eye class="h-4 w-4 text-teal-700" />
                                    </Button>
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                :links="purchases.links"
                :from="purchases.from"
                :to="purchases.to"
                :total="purchases.total"
            />
        </div>
    </AppLayout>
</template>
