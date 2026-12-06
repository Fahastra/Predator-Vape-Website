<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, Info, Store } from 'lucide-vue-next';
import StorefrontLayout from '@/layouts/StorefrontLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import { formatCurrency } from '@/lib/utils';
import type { PublicProduct } from '@/types';

defineProps<{
    product: PublicProduct;
}>();
</script>

<template>
    <Head :title="product.name" />

    <StorefrontLayout>
        <Link
            :href="route('catalog.index')"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-teal-700"
        >
            <ArrowLeft class="h-4 w-4" />
            <span>Kembali ke Katalog Produk</span>
        </Link>

        <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge variant="default">{{ product.category?.name }}</Badge>
                        <Badge variant="outline">{{ product.brand?.name }}</Badge>
                        <span class="text-xs font-mono text-slate-400">SKU: {{ product.sku }}</span>
                    </div>
                    <h1 class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl">
                        {{ product.name }}
                    </h1>
                    <p v-if="product.product_type || product.variant" class="mt-1.5 text-sm text-slate-600">
                        <span v-if="product.product_type">{{ product.product_type }}</span>
                        <span v-if="product.product_type && product.variant"> · </span>
                        <span v-if="product.variant">{{ product.variant }}</span>
                    </p>
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-xs font-medium text-slate-400">Harga Jual Toko</p>
                    <p class="text-3xl font-bold text-teal-700">
                        {{ formatCurrency(product.sell_price) }}
                    </p>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-100 pt-6 md:grid-cols-2">
                <div class="rounded-2xl bg-slate-50 p-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status Ketersediaan Real-Time</p>
                    <div class="mt-2.5 flex items-center gap-2.5">
                        <Badge
                            :variant="
                                product.stock_status === 'available'
                                    ? 'success'
                                    : product.stock_status === 'low_stock'
                                      ? 'warning'
                                      : 'destructive'
                            "
                        >
                            {{
                                product.stock_status === 'available'
                                    ? 'Stok Tersedia'
                                    : product.stock_status === 'low_stock'
                                      ? 'Stok Menipis'
                                      : 'Stok Habis'
                            }}
                        </Badge>
                        <span class="text-lg font-bold text-slate-900">{{ product.sellable_stock }} unit layak jual</span>
                    </div>
                    <p class="mt-2 flex items-start gap-1.5 text-xs text-slate-500">
                        <CheckCircle2 class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-600" />
                        <span>Hanya menghitung stok aktif yang lolos verifikasi FEFO (tidak kedaluwarsa).</span>
                    </p>
                </div>

                <div class="rounded-2xl bg-teal-50/70 p-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-teal-800">Pembelian Offline di Toko</p>
                    <p class="mt-2 flex items-start gap-2 text-sm text-teal-900">
                        <Store class="mt-0.5 h-4 w-4 shrink-0 text-teal-700" />
                        <span>
                            Kunjungi toko kami langsung untuk membeli produk ini dengan pembayaran tunai (Cash).
                        </span>
                    </p>
                </div>
            </div>

            <div v-if="product.notes" class="mt-6 rounded-2xl border border-slate-200 p-5">
                <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <Info class="h-3.5 w-3.5" />
                    Keterangan Produk
                </p>
                <p class="mt-2 text-sm leading-relaxed text-slate-700">{{ product.notes }}</p>
            </div>
        </div>
    </StorefrontLayout>
</template>
