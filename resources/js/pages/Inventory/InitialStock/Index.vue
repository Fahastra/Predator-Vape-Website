<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Info, Plus, Search } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { can, formatCurrency } from '@/lib/utils';
import type { Paginated, SharedPageProps } from '@/types';

interface InitialStockRow {
    id: number;
    adjustment_number: string;
    batch_code: string | null;
    product_id: number | null;
    sku: string | null;
    product_name: string | null;
    variant: string | null;
    expired_date: string | null;
    qty_adjusted: number;
    qty_remaining: number;
    unit_cost: number;
    cost_impact: number;
    user_name: string | null;
    notes: string;
    created_at: string | null;
}

interface ProductOption {
    id: number;
    sku: string;
    name: string;
    variant: string | null;
    category_name: string | null;
    has_expiry: boolean;
    buy_price: number;
}

const props = defineProps<{
    adjustments: Paginated<InitialStockRow>;
    today: string;
    sixMonthsDate: string;
    products: ProductOption[];
    filters: { search: string };
}>();

const page = usePage<SharedPageProps>();
const canCreate = computed(() => can(page.props.auth.user, 'adjustments.create'));

const search = ref(props.filters.search ?? '');
const modalOpen = ref(false);

const form = useForm({
    product_id: '' as string | number,
    qty: 1,
    unit_cost: 0,
    expired_date: '',
    batch_code: '',
    received_at: props.today,
    notes: 'Saldo awal stok hasil migrasi manual toko.',
});

const selectedProduct = computed(() =>
    props.products.find((p) => String(p.id) === String(form.product_id)),
);

const isNearExpiry = computed(() => {
    if (!selectedProduct.value?.has_expiry || !form.expired_date) return false;
    return form.expired_date > props.today && form.expired_date <= props.sixMonthsDate;
});

function onProductSelected(): void {
    if (!selectedProduct.value) return;
    form.unit_cost = selectedProduct.value.buy_price;
    if (!selectedProduct.value.has_expiry) {
        form.expired_date = '';
    }
}

function applySearch(): void {
    router.get(
        route('inventory.initial-stock.index'),
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
}

function submit(): void {
    form.post(route('inventory.initial-stock.store'), {
        onSuccess: () => {
            modalOpen.value = false;
            form.reset();
            form.received_at = props.today;
            form.notes = 'Saldo awal stok hasil migrasi manual toko.';
        },
    });
}
</script>

<template>
    <Head title="Saldo Awal Stok" />

    <AppLayout title="Saldo Awal Stok (Initial Stock / Go-Live)">
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-teal-200 bg-teal-50/70 px-5 py-4 text-sm text-teal-900">
            <Info class="mt-0.5 h-5 w-5 shrink-0 text-teal-700" />
            <p class="text-xs leading-relaxed">
                Gunakan menu ini untuk memasukkan stok fisik yang sudah tersedia di rak toko sebelum menggunakan aplikasi. Pencatatan di sini membentuk <strong>batch stok FEFO/FIFO</strong> beserta modal awal tanpa menciptakan faktur pembelian fiktif di Laporan Pembelian.
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center">
                <form class="relative w-full sm:max-w-xs" @submit.prevent="applySearch">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari no. ADJ, batch, produk..."
                        class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none"
                    />
                </form>

                <Button v-if="canCreate" @click="modalOpen = true">
                    <Plus class="h-4 w-4" />
                    <span>Input Saldo Awal Stok</span>
                </Button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">No. Penyesuaian & Waktu</th>
                            <th class="px-5 py-3">Produk & Batch</th>
                            <th class="px-5 py-3">Expired Date</th>
                            <th class="px-5 py-3 text-right">Qty Awal / Sisa</th>
                            <th class="px-5 py-3 text-right">Modal Awal</th>
                            <th class="px-5 py-3 text-right">Total Nilai</th>
                            <th class="px-5 py-3">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in adjustments.data" :key="row.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-mono text-xs font-bold text-slate-800">{{ row.adjustment_number }}</p>
                                <p class="text-xs text-slate-500">{{ row.created_at }} · {{ row.user_name }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <Link
                                    v-if="row.product_id"
                                    :href="route('master.products.show', row.product_id)"
                                    class="font-semibold text-slate-900 hover:text-teal-700"
                                >
                                    {{ row.product_name }}
                                </Link>
                                <p class="font-mono text-xs text-slate-500">{{ row.batch_code }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span v-if="row.expired_date" class="text-slate-800">{{ row.expired_date }}</span>
                                <span v-else class="text-slate-400">Non-Expired</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="font-semibold text-slate-900">{{ row.qty_adjusted }}</span>
                                <span class="text-xs text-slate-500"> (sisa {{ row.qty_remaining }})</span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700">{{ formatCurrency(row.unit_cost) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">{{ formatCurrency(row.cost_impact) }}</td>
                            <td class="max-w-xs truncate px-5 py-3.5 text-xs text-slate-500">{{ row.notes }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                :links="adjustments.links"
                :from="adjustments.from"
                :to="adjustments.to"
                :total="adjustments.total"
            />
        </div>

        <Modal
            v-model:open="modalOpen"
            max-width="2xl"
            title="Input Saldo Awal Stok (Initial Stock)"
            description="Membentuk batch stok aktif secara langsung beserta modal awalnya."
        >
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Produk *</label>
                    <select
                        v-model="form.product_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="onProductSelected"
                    >
                        <option value="" disabled>Pilih produk</option>
                        <option v-for="p in products" :key="p.id" :value="p.id">
                            [{{ p.sku }}] {{ p.name }} {{ p.variant ? `— ${p.variant}` : '' }}
                        </option>
                    </select>
                    <div v-if="selectedProduct" class="mt-1.5">
                        <Badge :variant="selectedProduct.has_expiry ? 'warning' : 'secondary'">
                            {{ selectedProduct.has_expiry ? 'Produk FEFO — Wajib Expired Date' : 'Non-Expired (FIFO)' }}
                        </Badge>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Jumlah Stok Awal *</label>
                        <input
                            v-model.number="form.qty"
                            type="number"
                            min="1"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.qty" class="mt-1 text-xs text-rose-600">{{ form.errors.qty }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Harga Modal Awal / Unit (Rp) *</label>
                        <input
                            v-model.number="form.unit_cost"
                            type="number"
                            min="0"
                            step="100"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.unit_cost" class="mt-1 text-xs text-rose-600">{{ form.errors.unit_cost }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">
                            Expired Date {{ selectedProduct?.has_expiry ? '*' : '' }}
                        </label>
                        <input
                            v-if="selectedProduct?.has_expiry"
                            v-model="form.expired_date"
                            type="date"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                        <input
                            v-else
                            type="text"
                            disabled
                            value="Non-Expired"
                            class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-400"
                        />
                        <p v-if="form.errors.expired_date" class="mt-1 text-xs text-rose-600">{{ form.errors.expired_date }}</p>
                    </div>
                </div>

                <div
                    v-if="isNearExpiry"
                    class="flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800"
                >
                    <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600" />
                    <span>Perhatian: Tanggal kedaluwarsa sudah masuk ambang peringatan ≤ 6 bulan.</span>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Kode Batch (Opsional)</label>
                        <input
                            v-model="form.batch_code"
                            type="text"
                            placeholder="Kosongkan untuk auto-generate"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.batch_code" class="mt-1 text-xs text-rose-600">{{ form.errors.batch_code }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Terima</label>
                        <input
                            v-model="form.received_at"
                            type="date"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan *</label>
                    <textarea
                        v-model="form.notes"
                        rows="2"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                    <p v-if="form.errors.notes" class="mt-1 text-xs text-rose-600">{{ form.errors.notes }}</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="modalOpen = false">Batal</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Saldo Awal' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
