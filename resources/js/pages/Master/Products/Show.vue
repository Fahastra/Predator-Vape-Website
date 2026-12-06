<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Layers } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import { formatCurrency } from '@/lib/utils';
import type { Product, ProductBatchItem } from '@/types';

defineProps<{
    product: Product;
    batches: ProductBatchItem[];
}>();
</script>

<template>
    <Head :title="`Detail Produk — ${product.name}`" />

    <AppLayout title="Detail Produk & Inspeksi Batch FEFO">
        <Link
            :href="route('master.products.index')"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-teal-700"
        >
            <ArrowLeft class="h-4 w-4" />
            <span>Kembali ke Daftar Produk</span>
        </Link>

        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge variant="default">{{ product.category?.name }}</Badge>
                        <Badge variant="outline">{{ product.brand?.name }}</Badge>
                        <Badge :variant="product.has_expiry ? 'warning' : 'secondary'">
                            {{ product.has_expiry ? 'Metode FEFO (Berkedaluwarsa)' : 'Metode FIFO (Non-Kedaluwarsa)' }}
                        </Badge>
                    </div>
                    <h2 class="mt-2.5 text-2xl font-bold text-slate-900">{{ product.name }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        <span class="font-mono">{{ product.sku }}</span>
                        <span v-if="product.product_type"> · {{ product.product_type }}</span>
                        <span v-if="product.variant"> · {{ product.variant }}</span>
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-4 rounded-xl bg-slate-50 px-5 py-3 text-right">
                    <div>
                        <p class="text-[11px] font-medium text-slate-500">Harga Beli Ref</p>
                        <p class="text-sm font-bold text-slate-800">{{ formatCurrency(product.buy_price) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500">Harga Jual</p>
                        <p class="text-sm font-bold text-teal-700">{{ formatCurrency(product.sell_price) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500">Stok Layak Jual</p>
                        <p class="text-sm font-bold text-slate-900">{{ product.sellable_stock }} pcs</p>
                    </div>
                </div>
            </div>

            <p v-if="product.notes" class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
                {{ product.notes }}
            </p>
        </div>

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="flex items-center gap-2 text-base font-bold text-slate-900">
                    <Layers class="h-4 w-4 text-teal-700" />
                    <span>Daftar Batch Stok (Urutan Prioritas {{ product.has_expiry ? 'FEFO' : 'FIFO' }})</span>
                </h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    Setiap batch menyimpan harga modal aktual (unit_cost) sebagai dasar perhitungan HPP.
                </p>
            </div>

            <div v-if="batches.length === 0" class="p-8 text-center text-sm text-slate-500">
                Belum ada batch stok tercatat untuk produk ini.
            </div>

            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode Batch</th>
                            <th class="px-5 py-3">Tanggal Masuk</th>
                            <th class="px-5 py-3">Tanggal Kedaluwarsa</th>
                            <th class="px-5 py-3 text-right">Modal (Unit Cost)</th>
                            <th class="px-5 py-3 text-right">Awal / Sisa</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="batch in batches" :key="batch.id">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-800">{{ batch.batch_code }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ batch.received_at }}</td>
                            <td class="px-5 py-3.5">
                                <template v-if="batch.expired_date_formatted">
                                    <span class="font-medium text-slate-800">{{ batch.expired_date_formatted }}</span>
                                    <span
                                        v-if="batch.days_left !== null"
                                        class="ml-1.5 text-xs"
                                        :class="batch.days_left <= 0 ? 'font-semibold text-rose-600' : batch.days_left <= 180 ? 'font-semibold text-amber-700' : 'text-slate-500'"
                                    >
                                        ({{ batch.days_left <= 0 ? 'Lewat' : `${batch.days_left} hari` }})
                                    </span>
                                </template>
                                <span v-else class="text-slate-400">Non-Expired</span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700">{{ formatCurrency(batch.unit_cost) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">
                                {{ batch.qty_remaining }} / {{ batch.qty_initial }} pcs
                            </td>
                            <td class="px-5 py-3.5">
                                <Badge
                                    :variant="
                                        batch.status === 'active'
                                            ? 'success'
                                            : batch.status === 'expired' || batch.status === 'written_off'
                                              ? 'destructive'
                                              : 'secondary'
                                    "
                                >
                                    {{ batch.status_label }}
                                </Badge>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
