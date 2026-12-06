<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { can, formatCurrency } from '@/lib/utils';
import type { Brand, Category, Paginated, Product, SharedPageProps } from '@/types';

const props = defineProps<{
    products: Paginated<Product>;
    categories: Pick<Category, 'id' | 'name' | 'default_has_expiry'>[];
    brands: Pick<Brand, 'id' | 'name'>[];
    filters: {
        search: string;
        category_id: number | null;
        brand_id: number | null;
        has_expiry: string;
    };
}>();

const page = usePage<SharedPageProps>();
const canManage = computed(() => can(page.props.auth.user, 'products.manage'));

const filterState = reactive({
    search: props.filters.search ?? '',
    category_id: props.filters.category_id ? String(props.filters.category_id) : '',
    brand_id: props.filters.brand_id ? String(props.filters.brand_id) : '',
    has_expiry: props.filters.has_expiry ?? 'all',
});

const modalOpen = ref(false);
const editing = ref<Product | null>(null);

const form = useForm({
    sku: '',
    barcode: '',
    category_id: '' as string | number,
    brand_id: '' as string | number,
    name: '',
    product_type: '',
    variant: '',
    has_expiry: false,
    buy_price: 0,
    sell_price: 0,
    min_stock_threshold: 5,
    notes: '',
    is_active: true,
});

function applyFilters(): void {
    router.get(
        route('master.products.index'),
        {
            search: filterState.search || undefined,
            category_id: filterState.category_id || undefined,
            brand_id: filterState.brand_id || undefined,
            has_expiry: filterState.has_expiry !== 'all' ? filterState.has_expiry : undefined,
        },
        { preserveState: true, replace: true },
    );
}

function handleCategoryChange(): void {
    if (editing.value) return;
    const selected = props.categories.find((c) => String(c.id) === String(form.category_id));
    if (selected) {
        form.has_expiry = selected.default_has_expiry;
    }
}

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.is_active = true;
    form.min_stock_threshold = 5;
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(product: Product): void {
    editing.value = product;
    form.sku = product.sku;
    form.barcode = product.barcode ?? '';
    form.category_id = product.category_id;
    form.brand_id = product.brand_id;
    form.name = product.name;
    form.product_type = product.product_type ?? '';
    form.variant = product.variant ?? '';
    form.has_expiry = product.has_expiry;
    form.buy_price = product.buy_price;
    form.sell_price = product.sell_price;
    form.min_stock_threshold = product.min_stock_threshold;
    form.notes = product.notes ?? '';
    form.is_active = product.is_active;
    form.clearErrors();
    modalOpen.value = true;
}

function submit(): void {
    if (editing.value) {
        form.put(route('master.products.update', editing.value.id), {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('master.products.store'), {
            onSuccess: () => {
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function destroy(product: Product): void {
    if (!confirm(`Hapus (soft delete) produk "${product.name}"?`)) return;
    router.delete(route('master.products.destroy', product.id));
}
</script>

<template>
    <Head title="Master Produk" />

    <AppLayout title="Master Katalog Produk">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 lg:flex-row lg:items-center lg:justify-between">
                <form class="grid flex-1 grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="applyFilters">
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="filterState.search"
                            type="search"
                            placeholder="Cari nama, SKU, varian..."
                            class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        />
                    </div>

                    <select
                        v-model="filterState.category_id"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="">Semua Kategori</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>

                    <select
                        v-model="filterState.brand_id"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="">Semua Merek</option>
                        <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
                    </select>

                    <select
                        v-model="filterState.has_expiry"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Tipe Expired</option>
                        <option value="yes">Berkedaluwarsa (FEFO)</option>
                        <option value="no">Non-Kedaluwarsa (FIFO)</option>
                    </select>
                </form>

                <Button v-if="canManage" class="shrink-0" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    <span>Tambah Produk</span>
                </Button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Produk & Varian</th>
                            <th class="px-5 py-3">Kategori / Merek</th>
                            <th class="px-5 py-3">Metode Stok</th>
                            <th class="px-5 py-3 text-right">Harga Beli Ref</th>
                            <th class="px-5 py-3 text-right">Harga Jual</th>
                            <th class="px-5 py-3 text-right">Stok Layak Jual</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="product in products.data" :key="product.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('master.products.show', product.id)"
                                    class="font-semibold text-slate-900 hover:text-teal-700"
                                >
                                    {{ product.name }}
                                </Link>
                                <p class="text-xs text-slate-500">
                                    <span class="font-mono">{{ product.sku }}</span>
                                    <span v-if="product.product_type"> · {{ product.product_type }}</span>
                                    <span v-if="product.variant"> · {{ product.variant }}</span>
                                </p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-800">{{ product.category?.name }}</p>
                                <p class="text-xs text-slate-500">{{ product.brand?.name }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <Badge :variant="product.has_expiry ? 'warning' : 'secondary'">
                                    {{ product.has_expiry ? 'FEFO (Expired)' : 'FIFO (Non-Exp)' }}
                                </Badge>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-600">{{ formatCurrency(product.buy_price) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">
                                {{ formatCurrency(product.sell_price) }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <Badge
                                    :variant="
                                        product.sellable_stock === 0
                                            ? 'destructive'
                                            : product.is_low_stock
                                              ? 'warning'
                                              : 'success'
                                    "
                                >
                                    {{ product.sellable_stock }} pcs
                                </Badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <Link :href="route('master.products.show', product.id)">
                                        <Button variant="ghost" size="icon" title="Detail & Batch">
                                            <Eye class="h-4 w-4 text-teal-700" />
                                        </Button>
                                    </Link>
                                    <Button v-if="canManage" variant="ghost" size="icon" @click="openEdit(product)">
                                        <Pencil class="h-4 w-4 text-slate-600" />
                                    </Button>
                                    <Button v-if="canManage" variant="ghost" size="icon" @click="destroy(product)">
                                        <Trash2 class="h-4 w-4 text-rose-600" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                :links="products.links"
                :from="products.from"
                :to="products.to"
                :total="products.total"
            />
        </div>

        <Modal
            v-model:open="modalOpen"
            max-width="2xl"
            :title="editing ? 'Edit Produk' : 'Tambah Produk Baru'"
            description="Jumlah stok dihitung otomatis dari batch pembelian / saldo awal untuk menjaga akurasi FEFO & HPP."
        >
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">SKU *</label>
                        <input
                            v-model="form.sku"
                            type="text"
                            required
                            placeholder="LIQ-FOOM-001"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.sku" class="mt-1 text-xs text-rose-600">{{ form.errors.sku }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Barcode (Opsional)</label>
                        <input
                            v-model="form.barcode"
                            type="text"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.barcode" class="mt-1 text-xs text-rose-600">{{ form.errors.barcode }}</p>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Produk *</label>
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        placeholder="Foom Iced Berry 30ml"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Kategori *</label>
                        <select
                            v-model="form.category_id"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                            @change="handleCategoryChange"
                        >
                            <option value="" disabled>Pilih kategori</option>
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <p v-if="form.errors.category_id" class="mt-1 text-xs text-rose-600">{{ form.errors.category_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Merek *</label>
                        <select
                            v-model="form.brand_id"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        >
                            <option value="" disabled>Pilih merek</option>
                            <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
                        </select>
                        <p v-if="form.errors.brand_id" class="mt-1 text-xs text-rose-600">{{ form.errors.brand_id }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tipe Produk</label>
                        <input
                            v-model="form.product_type"
                            type="text"
                            placeholder="Saltnic / Freebase / Pod System / Mesh Coil"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Varian (Rasa / Nikotin / Ohm / Warna)</label>
                        <input
                            v-model="form.variant"
                            type="text"
                            placeholder="Iced Berry 30mg / 30ml"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>
                </div>

                <label class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 text-sm">
                    <input
                        v-model="form.has_expiry"
                        type="checkbox"
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
                    />
                    <span>
                        <span class="block font-semibold text-slate-900">Produk Memiliki Tanggal Kedaluwarsa (Wajib FEFO)</span>
                        <span class="block text-xs text-slate-600">
                            Aktifkan untuk Liquid & Prefilled Pod. Saat pembelian, tanggal kedaluwarsa per batch wajib diisi dan dipantau ≤ 6 bulan.
                        </span>
                    </span>
                </label>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Harga Beli Ref (Rp) *</label>
                        <input
                            v-model.number="form.buy_price"
                            type="number"
                            min="0"
                            step="100"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.buy_price" class="mt-1 text-xs text-rose-600">{{ form.errors.buy_price }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Harga Jual (Rp) *</label>
                        <input
                            v-model.number="form.sell_price"
                            type="number"
                            min="0"
                            step="100"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.sell_price" class="mt-1 text-xs text-rose-600">{{ form.errors.sell_price }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Stok Minimum *</label>
                        <input
                            v-model.number="form.min_stock_threshold"
                            type="number"
                            min="0"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan (Notes)</label>
                    <textarea
                        v-model="form.notes"
                        rows="2"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                </div>

                <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-700" />
                    <span>Produk aktif (tampil di kasir & katalog pelanggan)</span>
                </label>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <Button variant="outline" @click="modalOpen = false">Batal</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Produk' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
