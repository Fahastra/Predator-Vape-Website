<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AlertTriangle, ArrowLeft, Plus, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import { formatCurrency } from '@/lib/utils';

interface ProductOption {
    id: number;
    sku: string;
    name: string;
    variant: string | null;
    category_name: string | null;
    brand_name: string | null;
    has_expiry: boolean;
    buy_price: number;
}

interface PurchaseLineForm {
    product_id: string | number;
    qty: number;
    unit_cost: number;
    expired_date: string;
    batch_code: string;
}

const props = defineProps<{
    today: string;
    sixMonthsDate: string;
    suppliers: Array<{ id: number; code: string; name: string }>;
    products: ProductOption[];
}>();

const form = useForm({
    supplier_id: '' as string | number,
    purchase_date: props.today,
    supplier_invoice_ref: '',
    notes: '',
    items: [
        {
            product_id: '',
            qty: 1,
            unit_cost: 0,
            expired_date: '',
            batch_code: '',
        },
    ] as PurchaseLineForm[],
});

const confirmNearExpiry = ref(false);

const productMap = computed(() => {
    const map = new Map<number, ProductOption>();
    for (const p of props.products) {
        map.set(p.id, p);
    }
    return map;
});

function getProduct(productId: string | number): ProductOption | undefined {
    if (!productId) return undefined;
    return productMap.value.get(Number(productId));
}

function isNearExpiry(line: PurchaseLineForm): boolean {
    const product = getProduct(line.product_id);
    if (!product?.has_expiry || !line.expired_date) return false;
    return line.expired_date > props.today && line.expired_date <= props.sixMonthsDate;
}

const hasAnyNearExpiry = computed(() => form.items.some((line) => isNearExpiry(line)));

const grandTotal = computed(() =>
    form.items.reduce((sum, item) => sum + Number(item.qty || 0) * Number(item.unit_cost || 0), 0),
);

function onProductSelected(index: number): void {
    const line = form.items[index];
    const product = getProduct(line.product_id);
    if (!product) return;

    line.unit_cost = product.buy_price;
    if (!product.has_expiry) {
        line.expired_date = '';
    }
}

function addLine(): void {
    form.items.push({
        product_id: '',
        qty: 1,
        unit_cost: 0,
        expired_date: '',
        batch_code: '',
    });
}

function removeLine(index: number): void {
    if (form.items.length <= 1) return;
    form.items.splice(index, 1);
}

function getFieldError(field: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[field];
}

function submit(): void {
    if (hasAnyNearExpiry.value && !confirmNearExpiry.value) {
        return;
    }

    form.post(route('inventory.purchases.store'));
}
</script>

<template>
    <Head title="Catat Pembelian Baru" />

    <AppLayout title="Catat Pembelian Baru (Stock-In)">
        <Link
            :href="route('inventory.purchases.index')"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-teal-700"
        >
            <ArrowLeft class="h-4 w-4" />
            <span>Kembali ke Daftar Pembelian</span>
        </Link>

        <form class="mt-4 space-y-6" @submit.prevent="submit">
            <!-- Header Transaksi -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-slate-900">Informasi Pembelian & Supplier</h2>
                    <div class="flex items-center gap-2">
                        <Badge variant="outline">Metode: Tunai (Cash)</Badge>
                        <Badge variant="success">Status Bayar: Paid</Badge>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Supplier *</label>
                        <select
                            v-model="form.supplier_id"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        >
                            <option value="" disabled>Pilih supplier pemasok</option>
                            <option v-for="s in suppliers" :key="s.id" :value="s.id">
                                {{ s.code }} — {{ s.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.supplier_id" class="mt-1 text-xs text-rose-600">{{ form.errors.supplier_id }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Pembelian *</label>
                        <input
                            v-model="form.purchase_date"
                            type="date"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.purchase_date" class="mt-1 text-xs text-rose-600">{{ form.errors.purchase_date }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">No. Faktur Supplier (Opsional)</label>
                        <input
                            v-model="form.supplier_invoice_ref"
                            type="text"
                            placeholder="Misal: INV-SUP-2026-081"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>
                </div>

                <div class="mt-4">
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Catatan Pembelian</label>
                    <textarea
                        v-model="form.notes"
                        rows="2"
                        placeholder="Catatan pengiriman, kondisi kemasan, atau info tambahan..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                </div>
            </div>

            <!-- Item Pembelian & Batch -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Daftar Barang Masuk & Batch FEFO</h2>
                        <p class="text-xs text-slate-500">
                            Tanggal kedaluwarsa otomatis wajib untuk produk bertipe FEFO (Liquid / Prefilled Pod) dan dinonaktifkan untuk non-expired.
                        </p>
                    </div>
                    <Button variant="outline" size="sm" @click="addLine">
                        <Plus class="h-4 w-4" />
                        <span>Tambah Baris</span>
                    </Button>
                </div>

                <div class="mt-4 space-y-4">
                    <div
                        v-for="(line, index) in form.items"
                        :key="index"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 p-4"
                    >
                        <div class="mb-3 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-600">Item #{{ index + 1 }}</span>
                                <Badge
                                    v-if="getProduct(line.product_id)"
                                    :variant="getProduct(line.product_id)?.has_expiry ? 'warning' : 'secondary'"
                                >
                                    {{
                                        getProduct(line.product_id)?.has_expiry
                                            ? 'Wajib Expired Date (FEFO)'
                                            : 'Non-Expired (FIFO)'
                                    }}
                                </Badge>
                                <Badge v-if="isNearExpiry(line)" variant="destructive">
                                    Ambang ≤ 6 Bulan!
                                </Badge>
                            </div>
                            <Button
                                v-if="form.items.length > 1"
                                variant="ghost"
                                size="sm"
                                @click="removeLine(index)"
                            >
                                <Trash2 class="h-4 w-4 text-rose-600" />
                            </Button>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                            <div class="md:col-span-4">
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Produk *</label>
                                <select
                                    v-model="line.product_id"
                                    required
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                                    @change="onProductSelected(index)"
                                >
                                    <option value="" disabled>Pilih produk</option>
                                    <option v-for="p in products" :key="p.id" :value="p.id">
                                        [{{ p.sku }}] {{ p.name }} {{ p.variant ? `— ${p.variant}` : '' }}
                                    </option>
                                </select>
                                <p v-if="getFieldError(`items.${index}.product_id`)" class="mt-1 text-xs text-rose-600">
                                    {{ getFieldError(`items.${index}.product_id`) }}
                                </p>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Qty *</label>
                                <input
                                    v-model.number="line.qty"
                                    type="number"
                                    min="1"
                                    required
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                                />
                                <p v-if="getFieldError(`items.${index}.qty`)" class="mt-1 text-xs text-rose-600">
                                    {{ getFieldError(`items.${index}.qty`) }}
                                </p>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Harga Modal (Rp) *</label>
                                <input
                                    v-model.number="line.unit_cost"
                                    type="number"
                                    min="0"
                                    step="100"
                                    required
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                                />
                                <p v-if="getFieldError(`items.${index}.unit_cost`)" class="mt-1 text-xs text-rose-600">
                                    {{ getFieldError(`items.${index}.unit_cost`) }}
                                </p>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-slate-700">
                                    Expired Date {{ getProduct(line.product_id)?.has_expiry ? '*' : '' }}
                                </label>
                                <input
                                    v-if="getProduct(line.product_id)?.has_expiry"
                                    v-model="line.expired_date"
                                    type="date"
                                    required
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                                />
                                <input
                                    v-else
                                    type="text"
                                    disabled
                                    value="Non-Expired"
                                    class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-400"
                                />
                                <p v-if="getFieldError(`items.${index}.expired_date`)" class="mt-1 text-xs text-rose-600">
                                    {{ getFieldError(`items.${index}.expired_date`) }}
                                </p>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Kode Batch (Opsional)</label>
                                <input
                                    v-model="line.batch_code"
                                    type="text"
                                    placeholder="Auto BCH-..."
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-xs focus:border-teal-600 focus:outline-none"
                                />
                                <p v-if="getFieldError(`items.${index}.batch_code`)" class="mt-1 text-xs text-rose-600">
                                    {{ getFieldError(`items.${index}.batch_code`) }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-2.5 flex justify-end text-xs text-slate-600">
                            Subtotal baris:
                            <span class="ml-1.5 font-bold text-slate-900">
                                {{ formatCurrency(Number(line.qty || 0) * Number(line.unit_cost || 0)) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Warning Banner <= 6 Bulan -->
            <div
                v-if="hasAnyNearExpiry"
                class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900"
            >
                <div class="flex items-start gap-3">
                    <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                    <div class="flex-1">
                        <p class="text-sm font-bold">Peringatan: Barang Masuk Sudah Berada Dalam Ambang ≤ 6 Bulan Kedaluwarsa</p>
                        <p class="mt-1 text-xs leading-relaxed text-amber-800">
                            Salah satu atau lebih item memiliki tanggal kedaluwarsa dalam 180 hari ke depan (≤ {{ sixMonthsDate }}). Pastikan barang ini memang layak diterima dari supplier.
                        </p>
                        <label class="mt-3 flex items-center gap-2 text-xs font-semibold text-amber-950">
                            <input
                                v-model="confirmNearExpiry"
                                type="checkbox"
                                class="h-4 w-4 rounded border-amber-400 text-amber-700 focus:ring-amber-600"
                            />
                            <span>Saya mengonfirmasi tetap menerima barang dengan masa kedaluwarsa ≤ 6 bulan ini.</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Footer Total & Submit -->
            <div class="flex flex-col items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:flex-row">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Nilai Pembelian (Tunai / Paid)</p>
                    <p class="text-2xl font-bold text-teal-700">{{ formatCurrency(grandTotal) }}</p>
                </div>

                <div class="flex items-center gap-3">
                    <Link :href="route('inventory.purchases.index')">
                        <Button variant="outline">Batal</Button>
                    </Link>
                    <Button
                        type="submit"
                        size="lg"
                        :disabled="form.processing || (hasAnyNearExpiry && !confirmNearExpiry)"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Pembelian & Buat Batch (Paid)' }}
                    </Button>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
