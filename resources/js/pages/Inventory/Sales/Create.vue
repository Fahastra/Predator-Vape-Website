<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Banknote,
    CheckCircle2,
    Layers,
    Minus,
    Plus,
    Search,
    ShoppingCart,
    Trash2,
} from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import { formatCurrency } from '@/lib/utils';

interface PosProduct {
    id: number;
    sku: string;
    barcode: string | null;
    name: string;
    product_type: string | null;
    variant: string | null;
    category_id: number;
    category_name: string | null;
    brand_name: string | null;
    has_expiry: boolean;
    sell_price: number;
    sellable_stock: number;
}

interface CartItem {
    product: PosProduct;
    qty: number;
}

interface FefoSlicePreview {
    batch_id: number;
    batch_code: string;
    expired_date: string | null;
    expired_date_formatted: string | null;
    qty_deducted: number;
    qty_remaining_before: number;
    qty_remaining_after: number;
}

interface FefoAllocationPreview {
    product_id: number;
    product_name: string;
    has_expiry: boolean;
    method: 'FEFO' | 'FIFO';
    requested_qty: number;
    allocated_qty: number;
    available_stock: number;
    sufficient: boolean;
    is_multi_batch: boolean;
    slices: FefoSlicePreview[];
}

const props = defineProps<{
    categories: Array<{ id: number; name: string; slug: string }>;
    customers: Array<{ id: number; code: string; name: string; phone: string | null }>;
    products: PosProduct[];
}>();

const search = ref('');
const selectedCategoryId = ref<number | null>(null);
const cart = ref<CartItem[]>([]);
const previews = ref<Record<number, FefoAllocationPreview>>({});
const loadingPreview = ref(false);

const form = useForm({
    customer_id: '' as string | number,
    cash_received: 0,
    notes: '',
    items: [] as Array<{ product_id: number; qty: number }>,
});

const filteredProducts = computed(() => {
    const q = search.value.trim().toLowerCase();

    return props.products.filter((p) => {
        if (selectedCategoryId.value && p.category_id !== selectedCategoryId.value) {
            return false;
        }

        if (!q) return true;

        return (
            p.name.toLowerCase().includes(q) ||
            p.sku.toLowerCase().includes(q) ||
            (p.barcode ?? '').toLowerCase().includes(q) ||
            (p.variant ?? '').toLowerCase().includes(q) ||
            (p.brand_name ?? '').toLowerCase().includes(q)
        );
    });
});

const totalAmount = computed(() =>
    cart.value.reduce((sum, item) => sum + item.qty * item.product.sell_price, 0),
);

const totalQty = computed(() => cart.value.reduce((sum, item) => sum + item.qty, 0));

const changeAmount = computed(() => Number(form.cash_received || 0) - totalAmount.value);

const hasInsufficientItem = computed(() =>
    cart.value.some((item) => {
        const preview = previews.value[item.product.id];
        if (preview) return !preview.sufficient;
        return item.qty > item.product.sellable_stock;
    }),
);

const canCheckout = computed(
    () =>
        cart.value.length > 0 &&
        !loadingPreview.value &&
        !hasInsufficientItem.value &&
        Number(form.cash_received || 0) >= totalAmount.value &&
        !form.processing,
);

function getCartQty(productId: number): number {
    return cart.value.find((c) => c.product.id === productId)?.qty ?? 0;
}

function addToCart(product: PosProduct): void {
    if (product.sellable_stock <= 0) return;

    const existing = cart.value.find((c) => c.product.id === product.id);
    if (existing) {
        if (existing.qty < product.sellable_stock) {
            existing.qty += 1;
        }
    } else {
        cart.value.push({ product, qty: 1 });
    }
}

function updateQty(productId: number, nextQty: number): void {
    const item = cart.value.find((c) => c.product.id === productId);
    if (!item) return;

    if (nextQty <= 0) {
        removeFromCart(productId);
        return;
    }

    item.qty = Math.min(nextQty, Math.max(1, item.product.sellable_stock));
}

function removeFromCart(productId: number): void {
    cart.value = cart.value.filter((c) => c.product.id !== productId);
    delete previews.value[productId];
}

function setExactCash(): void {
    form.cash_received = totalAmount.value;
}

function addCash(amount: number): void {
    form.cash_received = Number(form.cash_received || 0) + amount;
}

let previewTimer: ReturnType<typeof setTimeout> | null = null;

async function fetchFefoPreview(): Promise<void> {
    if (cart.value.length === 0) {
        previews.value = {};
        return;
    }

    loadingPreview.value = true;
    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

        const response = await fetch(route('inventory.sales.preview-fefo'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                items: cart.value.map((c) => ({
                    product_id: c.product.id,
                    qty: c.qty,
                })),
            }),
        });

        if (response.ok) {
            const payload = (await response.json()) as {
                allocations: Record<number, FefoAllocationPreview>;
            };
            previews.value = payload.allocations;
        }
    } finally {
        loadingPreview.value = false;
    }
}

watch(
    () => cart.value.map((c) => `${c.product.id}:${c.qty}`).join(','),
    () => {
        if (previewTimer) clearTimeout(previewTimer);
        previewTimer = setTimeout(fetchFefoPreview, 180);
    },
);

function submitSale(): void {
    if (!canCheckout.value) return;

    form.items = cart.value.map((c) => ({
        product_id: c.product.id,
        qty: c.qty,
    }));

    form.post(route('inventory.sales.store'));
}
</script>

<template>
    <Head title="Kasir Penjualan FEFO" />

    <AppLayout title="Kasir Penjualan (POS FEFO — Tunai)">
        <div class="mb-4 flex items-center justify-between">
            <Link
                :href="route('inventory.sales.index')"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-teal-700"
            >
                <ArrowLeft class="h-4 w-4" />
                <span>Riwayat Penjualan</span>
            </Link>

            <div class="flex items-center gap-2">
                <Badge variant="default">Alokasi Otomatis FEFO / FIFO</Badge>
                <Badge variant="success">Pembayaran: Tunai (Paid)</Badge>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <!-- KIRI: Katalog Pilih Produk -->
            <div class="space-y-4 xl:col-span-7">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Cari nama produk, SKU, barcode, merek, atau rasa..."
                            class="w-full rounded-xl border border-slate-300 py-2.5 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        />
                    </div>

                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            class="rounded-full px-3 py-1 text-xs font-medium transition cursor-pointer"
                            :class="
                                selectedCategoryId === null
                                    ? 'bg-teal-700 text-white'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                            "
                            @click="selectedCategoryId = null"
                        >
                            Semua
                        </button>
                        <button
                            v-for="cat in categories"
                            :key="cat.id"
                            type="button"
                            class="rounded-full px-3 py-1 text-xs font-medium transition cursor-pointer"
                            :class="
                                selectedCategoryId === cat.id
                                    ? 'bg-teal-700 text-white'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                            "
                            @click="selectedCategoryId = selectedCategoryId === cat.id ? null : cat.id"
                        >
                            {{ cat.name }}
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button
                        v-for="product in filteredProducts"
                        :key="product.id"
                        type="button"
                        :disabled="product.sellable_stock <= 0"
                        class="flex flex-col justify-between rounded-2xl border p-4 text-left transition"
                        :class="
                            product.sellable_stock <= 0
                                ? 'cursor-not-allowed border-slate-200 bg-slate-100/70 opacity-60'
                                : getCartQty(product.id) > 0
                                  ? 'cursor-pointer border-teal-500 bg-teal-50/40 ring-1 ring-teal-500/30'
                                  : 'cursor-pointer border-slate-200 bg-white hover:border-teal-400 hover:shadow-xs'
                        "
                        @click="addToCart(product)"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-teal-700">
                                    {{ product.category_name }} · {{ product.has_expiry ? 'FEFO' : 'FIFO' }}
                                </span>
                                <Badge :variant="product.sellable_stock > 0 ? 'success' : 'destructive'">
                                    {{ product.sellable_stock > 0 ? `Stok ${product.sellable_stock}` : 'Habis' }}
                                </Badge>
                            </div>
                            <p class="mt-1.5 text-sm font-bold text-slate-900">{{ product.name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                <span class="font-mono">{{ product.sku }}</span>
                                <span v-if="product.variant"> · {{ product.variant }}</span>
                            </p>
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5">
                            <span class="text-base font-bold text-slate-900">{{ formatCurrency(product.sell_price) }}</span>
                            <span
                                v-if="getCartQty(product.id) > 0"
                                class="rounded-full bg-teal-700 px-2.5 py-0.5 text-xs font-bold text-white"
                            >
                                {{ getCartQty(product.id) }} di keranjang
                            </span>
                            <span v-else-if="product.sellable_stock > 0" class="text-xs font-semibold text-teal-700">
                                + Tambah
                            </span>
                        </div>
                    </button>
                </div>
            </div>

            <!-- KANAN: Keranjang, Live FEFO Preview & Checkout Tunai -->
            <div class="xl:col-span-5">
                <div class="sticky top-20 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                        <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                            <ShoppingCart class="h-4 w-4 text-teal-700" />
                            <span>Keranjang Penjualan ({{ totalQty }} pcs)</span>
                        </h2>
                        <span v-if="loadingPreview" class="text-xs font-medium text-teal-700">Menghitung FEFO...</span>
                    </div>

                    <!-- Pelanggan -->
                    <div class="mt-4">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Pelanggan</label>
                        <select
                            v-model="form.customer_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        >
                            <option value="">Pelanggan Walk-In (Umum)</option>
                            <option v-for="c in customers" :key="c.id" :value="c.id">
                                {{ c.code }} — {{ c.name }} {{ c.phone ? `(${c.phone})` : '' }}
                            </option>
                        </select>
                    </div>

                    <!-- Isi Keranjang + Panduan Ambil Batch FEFO -->
                    <div class="mt-4 max-h-[380px] space-y-3 overflow-y-auto pr-1">
                        <div
                            v-if="cart.length === 0"
                            class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center text-xs text-slate-500"
                        >
                            Klik produk di sebelah kiri untuk menambahkan ke keranjang.<br />
                            Panduan pengambilan batch FEFO akan tampil otomatis di sini.
                        </div>

                        <div
                            v-for="item in cart"
                            :key="item.product.id"
                            class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-slate-900">{{ item.product.name }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ formatCurrency(item.product.sell_price) }} × {{ item.qty }} =
                                        <span class="font-semibold text-slate-800">
                                            {{ formatCurrency(item.product.sell_price * item.qty) }}
                                        </span>
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-md p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
                                    @click="removeFromCart(item.product.id)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>

                            <!-- Stepper -->
                            <div class="mt-2.5 flex items-center justify-between">
                                <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white">
                                    <button
                                        type="button"
                                        class="px-2.5 py-1 text-slate-600 hover:bg-slate-100 cursor-pointer"
                                        @click="updateQty(item.product.id, item.qty - 1)"
                                    >
                                        <Minus class="h-3.5 w-3.5" />
                                    </button>
                                    <input
                                        :value="item.qty"
                                        type="number"
                                        min="1"
                                        :max="item.product.sellable_stock"
                                        class="w-12 border-x border-slate-200 py-1 text-center text-xs font-bold focus:outline-none"
                                        @change="
                                            updateQty(
                                                item.product.id,
                                                Number(($event.target as HTMLInputElement).value),
                                            )
                                        "
                                    />
                                    <button
                                        type="button"
                                        class="px-2.5 py-1 text-slate-600 hover:bg-slate-100 cursor-pointer"
                                        @click="updateQty(item.product.id, item.qty + 1)"
                                    >
                                        <Plus class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <span class="text-[11px] text-slate-500">
                                    Maks layak jual: {{ item.product.sellable_stock }}
                                </span>
                            </div>

                            <!-- Live FEFO Picking Preview -->
                            <div
                                v-if="previews[item.product.id]"
                                class="mt-2.5 rounded-lg border px-3 py-2 text-xs"
                                :class="
                                    !previews[item.product.id].sufficient
                                        ? 'border-rose-200 bg-rose-50 text-rose-800'
                                        : previews[item.product.id].is_multi_batch
                                          ? 'border-amber-200 bg-amber-50 text-amber-900'
                                          : 'border-teal-200 bg-teal-50/70 text-teal-900'
                                "
                            >
                                <div class="flex items-center justify-between gap-2 font-semibold">
                                    <span class="inline-flex items-center gap-1">
                                        <Layers class="h-3.5 w-3.5" />
                                        Panduan Ambil Rak ({{ previews[item.product.id].method }})
                                    </span>
                                    <Badge
                                        v-if="previews[item.product.id].is_multi_batch"
                                        variant="warning"
                                    >
                                        Multi-Batch Split ({{ previews[item.product.id].slices.length }} Batch)
                                    </Badge>
                                </div>

                                <p
                                    v-if="!previews[item.product.id].sufficient"
                                    class="mt-1 flex items-center gap-1 font-medium text-rose-700"
                                >
                                    <AlertTriangle class="h-3.5 w-3.5 shrink-0" />
                                    Stok layak jual hanya tersedia {{ previews[item.product.id].available_stock }} pcs!
                                </p>

                                <ul v-else class="mt-1.5 space-y-1">
                                    <li
                                        v-for="slice in previews[item.product.id].slices"
                                        :key="slice.batch_id"
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <span>
                                            Ambil <strong>{{ slice.qty_deducted }} pcs</strong> dari
                                            <span class="font-mono font-semibold">{{ slice.batch_code }}</span>
                                        </span>
                                        <span class="text-[11px] opacity-80">
                                            {{ slice.expired_date_formatted ? `Exp: ${slice.expired_date_formatted}` : 'Non-Exp' }}
                                        </span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan Pembayaran Tunai (Tanpa Diskon) -->
                    <div class="mt-5 space-y-3 border-t border-slate-200 pt-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-600">Total Belanja</span>
                            <span class="text-2xl font-bold text-slate-900">{{ formatCurrency(totalAmount) }}</span>
                        </div>

                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label class="text-xs font-semibold text-slate-700">Uang Tunai Diterima (Rp) *</label>
                                <button
                                    type="button"
                                    class="text-xs font-semibold text-teal-700 hover:underline cursor-pointer"
                                    @click="setExactCash"
                                >
                                    Uang Pas
                                </button>
                            </div>
                            <div class="relative">
                                <Banknote class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    v-model.number="form.cash_received"
                                    type="number"
                                    min="0"
                                    step="500"
                                    required
                                    class="w-full rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-base font-bold focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                                />
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <button
                                    v-for="nominal in [50000, 100000, 200000, 500000]"
                                    :key="nominal"
                                    type="button"
                                    class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer"
                                    @click="addCash(nominal)"
                                >
                                    +{{ nominal / 1000 }}rb
                                </button>
                            </div>
                            <p v-if="form.errors.cash_received" class="mt-1 text-xs text-rose-600">
                                {{ form.errors.cash_received }}
                            </p>
                        </div>

                        <div
                            v-if="cart.length > 0"
                            class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold"
                            :class="
                                changeAmount >= 0
                                    ? 'bg-emerald-50 text-emerald-800'
                                    : 'bg-rose-50 text-rose-700'
                            "
                        >
                            <span>{{ changeAmount >= 0 ? 'Kembalian Tunai' : 'Uang Kurang' }}</span>
                            <span>{{ formatCurrency(Math.abs(changeAmount)) }}</span>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Catatan (Opsional)</label>
                            <input
                                v-model="form.notes"
                                type="text"
                                placeholder="Catatan transaksi..."
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                            />
                        </div>

                        <Button
                            type="button"
                            size="lg"
                            class="w-full"
                            :disabled="!canCheckout"
                            @click="submitSale"
                        >
                            <CheckCircle2 class="h-4 w-4" />
                            <span>
                                {{ form.processing ? 'Memproses FEFO...' : 'Selesaikan Penjualan (Tunai / Paid)' }}
                            </span>
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
