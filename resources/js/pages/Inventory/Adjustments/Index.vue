<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Flame, Plus, Search } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { can, formatCurrency } from '@/lib/utils';
import type { Paginated, SharedPageProps } from '@/types';

interface AdjustmentRow {
    id: number;
    adjustment_number: string;
    reason_type: string;
    reason_label: string;
    is_stock_loss: boolean;
    batch_code: string | null;
    product_id: number | null;
    sku: string | null;
    product_name: string | null;
    variant: string | null;
    qty_adjusted: number;
    cost_impact: number;
    user_name: string;
    notes: string;
    created_at: string | null;
}

interface BatchOption {
    id: number;
    batch_code: string;
    sku: string | null;
    product_name: string | null;
    variant: string | null;
    qty_remaining: number;
    unit_cost: number;
    expired_date: string | null;
    is_expired: boolean;
}

const props = defineProps<{
    adjustments: Paginated<AdjustmentRow>;
    adjustableBatches: BatchOption[];
    reasonTypes: Array<{ value: string; label: string }>;
    filters: {
        search: string;
        reason_type: string;
        date_from: string;
        date_to: string;
    };
}>();

const page = usePage<SharedPageProps>();
const canCreate = computed(() => can(page.props.auth.user, 'adjustments.create'));

const filterState = reactive({
    search: props.filters.search ?? '',
    reason_type: props.filters.reason_type ?? 'all',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

const adjustmentModalOpen = ref(false);
const writeOffModalOpen = ref(false);

const form = useForm({
    product_batch_id: '' as string | number,
    reason_type: 'opname_deficit',
    qty: 1,
    notes: '',
});

const writeOffForm = useForm({
    product_batch_id: '' as string | number,
    notes: 'Pemusnahan fisik barang kedaluwarsa sesuai prosedur FEFO.',
});

const expiredBatches = computed(() => props.adjustableBatches.filter((b) => b.is_expired));

const selectableBatchesForOpname = computed(() =>
    form.reason_type === 'opname_surplus'
        ? props.adjustableBatches.filter((b) => !b.is_expired)
        : props.adjustableBatches,
);

const selectedBatch = computed(() =>
    props.adjustableBatches.find((b) => String(b.id) === String(form.product_batch_id)),
);

const selectedWriteOffBatch = computed(() =>
    expiredBatches.value.find((b) => String(b.id) === String(writeOffForm.product_batch_id)),
);

function applyFilters(): void {
    router.get(
        route('inventory.adjustments.index'),
        {
            search: filterState.search || undefined,
            reason_type: filterState.reason_type !== 'all' ? filterState.reason_type : undefined,
            date_from: filterState.date_from || undefined,
            date_to: filterState.date_to || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    filterState.search = '';
    filterState.reason_type = 'all';
    filterState.date_from = '';
    filterState.date_to = '';
    applyFilters();
}

function submitAdjustment(): void {
    form.post(route('inventory.adjustments.store'), {
        onSuccess: () => {
            adjustmentModalOpen.value = false;
            form.reset();
            form.reason_type = 'opname_deficit';
            form.qty = 1;
        },
    });
}

function submitWriteOff(): void {
    writeOffForm.post(route('inventory.adjustments.write-off'), {
        onSuccess: () => {
            writeOffModalOpen.value = false;
            writeOffForm.reset();
            writeOffForm.notes = 'Pemusnahan fisik barang kedaluwarsa sesuai prosedur FEFO.';
        },
    });
}
</script>

<template>
    <Head title="Penyesuaian Stok & Expired Write-Off" />

    <AppLayout title="Penyesuaian Stok (Stock Opname, Rusak & Expired Write-Off)">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col gap-3 border-b border-slate-200 p-5">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Riwayat Penyesuaian & Pemusnahan Stok</h2>
                        <p class="text-xs text-slate-500">
                            Setiap koreksi opname, barang rusak, dan pemusnahan expired tercatat dengan dampak biaya modalnya untuk Laporan Laba Rugi.
                        </p>
                    </div>

                    <div v-if="canCreate" class="flex flex-wrap items-center gap-2">
                        <Button variant="destructive" size="sm" @click="writeOffModalOpen = true">
                            <Flame class="h-4 w-4" />
                            <span>Expired Write-Off ({{ expiredBatches.length }})</span>
                        </Button>
                        <Button size="sm" @click="adjustmentModalOpen = true">
                            <Plus class="h-4 w-4" />
                            <span>Stock Opname / Rusak</span>
                        </Button>
                    </div>
                </div>

                <form class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="applyFilters">
                    <div class="relative lg:col-span-2">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="filterState.search"
                            type="search"
                            placeholder="Cari no. ADJ, batch, produk, catatan..."
                            class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>

                    <select
                        v-model="filterState.reason_type"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="all">Semua Tipe Penyesuaian</option>
                        <option v-for="r in reasonTypes" :key="r.value" :value="r.value">{{ r.label }}</option>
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

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">No. ADJ & Waktu</th>
                            <th class="px-5 py-3">Produk & Batch</th>
                            <th class="px-5 py-3">Jenis Penyesuaian</th>
                            <th class="px-5 py-3 text-right">Qty</th>
                            <th class="px-5 py-3 text-right">Dampak Modal</th>
                            <th class="px-5 py-3">Petugas & Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in adjustments.data" :key="row.id" class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <p class="font-mono text-xs font-bold text-slate-800">{{ row.adjustment_number }}</p>
                                <p class="text-xs text-slate-500">{{ row.created_at }} WIB</p>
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
                                <Badge
                                    :variant="
                                        row.reason_type === 'expired_write_off' || row.reason_type === 'damaged'
                                            ? 'destructive'
                                            : row.reason_type === 'opname_deficit'
                                              ? 'warning'
                                              : 'success'
                                    "
                                >
                                    {{ row.reason_label }}
                                </Badge>
                            </td>
                            <td
                                class="px-5 py-3.5 text-right font-bold"
                                :class="row.qty_adjusted > 0 ? 'text-emerald-700' : 'text-rose-600'"
                            >
                                {{ row.qty_adjusted > 0 ? `+${row.qty_adjusted}` : row.qty_adjusted }}
                            </td>
                            <td
                                class="px-5 py-3.5 text-right font-semibold"
                                :class="row.is_stock_loss ? 'text-rose-600' : 'text-slate-800'"
                            >
                                {{ formatCurrency(row.cost_impact) }}
                            </td>
                            <td class="max-w-xs px-5 py-3.5">
                                <p class="text-xs font-medium text-slate-800">{{ row.user_name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ row.notes }}</p>
                            </td>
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

        <!-- Modal Stock Opname / Damaged -->
        <Modal
            v-model:open="adjustmentModalOpen"
            title="Catat Stock Opname / Barang Rusak"
            description="Sesuaikan stok batch berdasarkan hasil hitung fisik (opname) atau kerusakan barang."
        >
            <form class="space-y-4" @submit.prevent="submitAdjustment">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Jenis Penyesuaian *</label>
                    <select
                        v-model="form.reason_type"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="form.product_batch_id = ''"
                    >
                        <option value="opname_deficit">Stock Opname — Selisih Kurang (-)</option>
                        <option value="damaged">Barang Rusak / Bocor (-)</option>
                        <option value="opname_surplus">Stock Opname — Surplus (+)</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Pilih Batch Stok *</label>
                    <select
                        v-model="form.product_batch_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    >
                        <option value="" disabled>Pilih batch produk</option>
                        <option v-for="b in selectableBatchesForOpname" :key="b.id" :value="b.id">
                            [{{ b.batch_code }}] {{ b.product_name }} — Sisa {{ b.qty_remaining }} pcs {{ b.expired_date ? `(Exp: ${b.expired_date})` : '(Non-Exp)' }}
                        </option>
                    </select>
                    <p v-if="form.errors.product_batch_id" class="mt-1 text-xs text-rose-600">
                        {{ form.errors.product_batch_id }}
                    </p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Jumlah Penyesuaian (Qty) *</label>
                    <input
                        v-model.number="form.qty"
                        type="number"
                        min="1"
                        :max="form.reason_type !== 'opname_surplus' && selectedBatch ? selectedBatch.qty_remaining : undefined"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                    <p v-if="selectedBatch" class="mt-1 text-xs text-slate-500">
                        Estimasi dampak biaya modal:
                        <strong>
                            {{
                                formatCurrency(
                                    (form.reason_type === 'opname_surplus' ? 1 : -1) *
                                        Number(form.qty || 0) *
                                        selectedBatch.unit_cost,
                                )
                            }}
                        </strong>
                    </p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Alasan / Catatan Wajib *</label>
                    <textarea
                        v-model="form.notes"
                        rows="3"
                        required
                        minlength="5"
                        placeholder="Contoh: Botol bocor saat pemindahan rak display..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                    <p v-if="form.errors.notes" class="mt-1 text-xs text-rose-600">{{ form.errors.notes }}</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="adjustmentModalOpen = false">Batal</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Penyesuaian' }}
                    </Button>
                </div>
            </form>
        </Modal>

        <!-- Modal Expired Write-Off -->
        <Modal
            v-model:open="writeOffModalOpen"
            title="Pemusnahan Barang Kedaluwarsa (Expired Write-Off)"
            description="Hanya menampilkan batch yang sudah melewati tanggal kedaluwarsa dengan sisa stok > 0."
        >
            <div v-if="expiredBatches.length === 0" class="rounded-xl bg-emerald-50 p-5 text-center text-sm text-emerald-700">
                Tidak ada batch kedaluwarsa yang tersisa untuk dimusnahkan.
            </div>

            <form v-else class="space-y-4" @submit.prevent="submitWriteOff">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Pilih Batch Kedaluwarsa *</label>
                    <select
                        v-model="writeOffForm.product_batch_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-rose-600 focus:outline-none"
                    >
                        <option value="" disabled>Pilih batch expired</option>
                        <option v-for="b in expiredBatches" :key="b.id" :value="b.id">
                            [{{ b.batch_code }}] {{ b.product_name }} — Sisa {{ b.qty_remaining }} pcs (Exp: {{ b.expired_date }})
                        </option>
                    </select>
                </div>

                <div
                    v-if="selectedWriteOffBatch"
                    class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-900"
                >
                    Akan memusnahkan seluruh <strong>{{ selectedWriteOffBatch.qty_remaining }} pcs</strong> dengan total
                    kerugian modal
                    <strong>
                        {{ formatCurrency(selectedWriteOffBatch.qty_remaining * selectedWriteOffBatch.unit_cost) }}
                    </strong>
                    (otomatis diperhitungkan pada Laporan Laba Rugi Manager).
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Berita Acara Pemusnahan *</label>
                    <textarea
                        v-model="writeOffForm.notes"
                        rows="3"
                        required
                        minlength="5"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-600 focus:outline-none"
                    />
                    <p v-if="writeOffForm.errors.notes" class="mt-1 text-xs text-rose-600">
                        {{ writeOffForm.errors.notes }}
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="writeOffModalOpen = false">Batal</Button>
                    <Button type="submit" variant="destructive" :disabled="writeOffForm.processing">
                        {{ writeOffForm.processing ? 'Memproses...' : 'Konfirmasi Expired Write-Off' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
