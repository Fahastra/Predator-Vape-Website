<script setup lang="ts">
import { reactive, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCircle2, Filter, Package, Search, Sparkles } from 'lucide-vue-next';
import StorefrontLayout from '@/layouts/StorefrontLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { formatCurrency } from '@/lib/utils';
import type { Brand, Category, Paginated, PublicProduct } from '@/types';

const props = defineProps<{
    products: Paginated<PublicProduct>;
    categories: Pick<Category, 'id' | 'name' | 'slug'>[];
    brands: Pick<Brand, 'id' | 'name' | 'slug'>[];
    filters: {
        search: string;
        category: string;
        brand: string;
        availability: string;
    };
}>();

const state = reactive({
    search: props.filters.search ?? '',
    category: props.filters.category ?? '',
    brand: props.filters.brand ?? '',
    availability: props.filters.availability ?? 'all',
});

let timer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(): void {
    router.get(
        route('catalog.index'),
        {
            search: state.search || undefined,
            category: state.category || undefined,
            brand: state.brand || undefined,
            availability: state.availability !== 'all' ? state.availability : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

watch(
    () => state.search,
    () => {
        if (timer) clearTimeout(timer);
        timer = setTimeout(applyFilters, 300);
    },
);

function selectCategory(slug: string): void {
    state.category = state.category === slug ? '' : slug;
    applyFilters();
}

function resetFilters(): void {
    state.search = '';
    state.category = '';
    state.brand = '';
    state.availability = 'all';
    applyFilters();
}
</script>

<template>
    <Head title="Katalog Produk Real-Time" />

    <StorefrontLayout>
        <!-- Hero banner -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-teal-900 px-6 py-9 text-white shadow-lg sm:px-10">
            <div class="relative z-10 max-w-2xl">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-teal-500/20 px-3 py-1 text-xs font-semibold text-teal-300 ring-1 ring-teal-400/30">
                    <Sparkles class="h-3.5 w-3.5" />
                    <span>Stok Layak Jual Terverifikasi FEFO</span>
                </div>
                <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">
                    Cek Ketersediaan Stok Sebelum Datang ke Toko
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-300">
                    Seluruh jumlah stok yang ditampilkan di katalog ini diperbarui secara real-time dan hanya menghitung produk dalam kondisi layak jual (tidak termasuk stok kedaluwarsa).
                </p>
            </div>
        </section>

        <!-- Search & Filter bar -->
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="relative md:col-span-5">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="state.search"
                        type="search"
                        placeholder="Cari liquid, device, pod, coil, rasa, atau SKU..."
                        class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                    />
                </div>

                <div class="md:col-span-3">
                    <select
                        v-model="state.brand"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        @change="applyFilters"
                    >
                        <option value="">Semua Merek</option>
                        <option v-for="b in brands" :key="b.id" :value="b.slug">{{ b.name }}</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <select
                        v-model="state.availability"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Ketersediaan</option>
                        <option value="in_stock">Hanya Stok Tersedia</option>
                    </select>
                </div>

                <div class="md:col-span-1">
                    <Button variant="outline" class="w-full" @click="resetFilters">Reset</Button>
                </div>
            </div>

            <!-- Category pills -->
            <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3.5">
                <span class="inline-flex items-center gap-1 text-xs font-medium text-slate-500">
                    <Filter class="h-3.5 w-3.5" />
                    Kategori:
                </span>
                <button
                    type="button"
                    class="rounded-full px-3 py-1 text-xs font-medium transition cursor-pointer"
                    :class="
                        state.category === ''
                            ? 'bg-teal-700 text-white'
                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                    "
                    @click="selectCategory('')"
                >
                    Semua
                </button>
                <button
                    v-for="cat in categories"
                    :key="cat.id"
                    type="button"
                    class="rounded-full px-3 py-1 text-xs font-medium transition cursor-pointer"
                    :class="
                        state.category === cat.slug
                            ? 'bg-teal-700 text-white'
                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                    "
                    @click="selectCategory(cat.slug)"
                >
                    {{ cat.name }}
                </button>
            </div>
        </section>

        <!-- Product Grid -->
        <section class="mt-6">
            <div v-if="products.data.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                <Package class="mx-auto h-10 w-10 text-slate-400" />
                <h2 class="mt-3 text-base font-semibold text-slate-800">Produk tidak ditemukan</h2>
                <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci pencarian atau filter kategori Anda.</p>
                <Button variant="outline" class="mt-4" @click="resetFilters">Tampilkan Semua Produk</Button>
            </div>

            <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <Link
                    v-for="product in products.data"
                    :key="product.id"
                    :href="route('catalog.show', product.id)"
                    class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-md"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-teal-700">
                                {{ product.category?.name }}
                            </span>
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
                                        ? `Stok: ${product.sellable_stock}`
                                        : product.stock_status === 'low_stock'
                                          ? `Terbatas (${product.sellable_stock})`
                                          : 'Stok Habis'
                                }}
                            </Badge>
                        </div>

                        <h2 class="mt-2.5 text-base font-bold text-slate-900 group-hover:text-teal-700">
                            {{ product.name }}
                        </h2>

                        <p class="mt-1 text-xs font-medium text-slate-500">
                            {{ product.brand?.name }}
                            <span v-if="product.product_type"> · {{ product.product_type }}</span>
                        </p>

                        <p v-if="product.variant" class="mt-2 rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs text-slate-600">
                            {{ product.variant }}
                        </p>
                    </div>

                    <div class="mt-5 flex items-end justify-between border-t border-slate-100 pt-3.5">
                        <div>
                            <p class="text-[11px] text-slate-400">Harga Toko</p>
                            <p class="text-lg font-bold text-slate-900">
                                {{ formatCurrency(product.sell_price) }}
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1 text-xs font-medium text-teal-700">
                            <CheckCircle2 v-if="product.sellable_stock > 0" class="h-3.5 w-3.5" />
                            Detail
                        </span>
                    </div>
                </Link>
            </div>

            <div v-if="products.links.length > 3" class="mt-6 rounded-2xl border border-slate-200 bg-white">
                <Pagination :links="products.links" :from="products.from" :to="products.to" :total="products.total" />
            </div>
        </section>
    </StorefrontLayout>
</template>
