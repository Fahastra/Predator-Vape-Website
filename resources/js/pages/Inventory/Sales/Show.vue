<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Ban, Layers, Printer } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import { can, formatCurrency } from '@/lib/utils';
import type { SharedPageProps } from '@/types';

interface SaleDetail {
    id: number;
    invoice_number: string;
    sale_date: string | null;
    paid_at: string | null;
    total_amount: number;
    total_cogs?: number;
    gross_profit?: number;
    gross_margin_percent?: number;
    payment_method: string;
    payment_status: string;
    payment_status_label: string;
    cash_received: number;
    change_amount: number;
    status: 'completed' | 'voided';
    status_label: string;
    voided_at: string | null;
    void_reason: string | null;
    notes: string | null;
    customer: {
        code: string;
        name: string;
        phone: string | null;
    } | null;
    user_name: string | null;
    items: Array<{
        id: number;
        product_id: number;
        sku: string | null;
        product_name: string | null;
        variant: string | null;
        has_expiry: boolean;
        qty: number;
        unit_sell_price: number;
        subtotal: number;
        total_cogs?: number;
        gross_profit?: number;
        batches: Array<{
            id: number;
            batch_code: string | null;
            expired_date: string | null;
            qty_deducted: number;
            unit_cost?: number;
            cogs_subtotal?: number;
        }>;
    }>;
}

const props = defineProps<{
    sale: SaleDetail;
    canViewProfit: boolean;
}>();

const page = usePage<SharedPageProps>();
const canVoid = computed(() => can(page.props.auth.user, 'sales.void'));

const voidModalOpen = ref(false);
const voidForm = useForm({
    void_reason: '',
});

function submitVoid(): void {
    voidForm.post(route('inventory.sales.void', props.sale.id), {
        onSuccess: () => {
            voidModalOpen.value = false;
            voidForm.reset();
        },
    });
}
</script>

<template>
    <Head :title="`Penjualan ${sale.invoice_number}`" />

    <AppLayout title="Detail Transaksi Penjualan FEFO">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                :href="route('inventory.sales.index')"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-teal-700"
            >
                <ArrowLeft class="h-4 w-4" />
                <span>Kembali ke Riwayat Penjualan</span>
            </Link>

            <div class="flex items-center gap-2">
                <a :href="route('inventory.sales.receipt', sale.id)" target="_blank" rel="noopener">
                    <Button variant="outline" size="sm">
                        <Printer class="h-4 w-4" />
                        <span>Cetak Struk PDF</span>
                    </Button>
                </a>

                <Button
                    v-if="canVoid && sale.status === 'completed'"
                    variant="destructive"
                    size="sm"
                    @click="voidModalOpen = true"
                >
                    <Ban class="h-4 w-4" />
                    <span>Batalkan (Void) Penjualan</span>
                </Button>
            </div>
        </div>

        <div
            v-if="sale.status === 'voided'"
            class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"
        >
            <p class="font-bold">Transaksi Penjualan Dibatalkan (Void) pada {{ sale.voided_at }} WIB</p>
            <p class="mt-1 text-xs">Alasan: {{ sale.void_reason }}</p>
        </div>

        <!-- Ringkasan Transaksi -->
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-lg font-bold text-slate-900">{{ sale.invoice_number }}</span>
                        <Badge :variant="sale.status === 'completed' ? 'default' : 'destructive'">
                            {{ sale.status_label }}
                        </Badge>
                        <Badge variant="success">{{ sale.payment_method }} · {{ sale.payment_status_label }}</Badge>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Waktu: {{ sale.sale_date }} WIB · Kasir: {{ sale.user_name }}
                    </p>
                    <p class="mt-1 text-xs text-slate-600">
                        Pelanggan:
                        <strong>{{ sale.customer ? `${sale.customer.name} (${sale.customer.code})` : 'Pelanggan Walk-In' }}</strong>
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-4 rounded-xl bg-slate-50 px-5 py-3 text-right">
                    <div>
                        <p class="text-[11px] font-medium text-slate-500">Total Belanja</p>
                        <p class="text-base font-bold text-teal-700">{{ formatCurrency(sale.total_amount) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500">Tunai Diterima</p>
                        <p class="text-sm font-semibold text-slate-800">{{ formatCurrency(sale.cash_received) }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500">Kembalian</p>
                        <p class="text-sm font-semibold text-slate-800">{{ formatCurrency(sale.change_amount) }}</p>
                    </div>
                </div>
            </div>

            <!-- Ringkasan HPP & Laba Kotor (Khusus Manager) -->
            <div
                v-if="canViewProfit"
                class="mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-5 sm:grid-cols-3"
            >
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                    <p class="text-xs font-medium text-slate-500">Total HPP Aktual (Batch COGS)</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">{{ formatCurrency(sale.total_cogs ?? 0) }}</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5">
                    <p class="text-xs font-medium text-emerald-700">Laba Kotor (Gross Profit)</p>
                    <p class="mt-1 text-lg font-bold text-emerald-800">{{ formatCurrency(sale.gross_profit ?? 0) }}</p>
                </div>
                <div class="rounded-xl border border-teal-200 bg-teal-50/70 p-3.5">
                    <p class="text-xs font-medium text-teal-700">Margin Laba Kotor</p>
                    <p class="mt-1 text-lg font-bold text-teal-800">{{ sale.gross_margin_percent ?? 0 }}%</p>
                </div>
            </div>
        </div>

        <!-- Detail Item & Pemecahan Alokasi FEFO per Batch -->
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                    <Layers class="h-4 w-4 text-teal-700" />
                    <span>Rincian Item Terjual & Alokasi Pemotongan Batch FEFO</span>
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Pada struk cetak pelanggan, setiap produk tampil rapi 1 baris; tabel ini menyimpan jejak pemecahan batch secara penuh untuk audit.
                </p>
            </div>

            <div class="divide-y divide-slate-200">
                <div v-for="item in sale.items" :key="item.id" class="p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <Link
                                :href="route('master.products.show', item.product_id)"
                                class="text-sm font-bold text-slate-900 hover:text-teal-700"
                            >
                                {{ item.product_name }}
                            </Link>
                            <p class="text-xs text-slate-500">
                                <span class="font-mono">{{ item.sku }}</span>
                                <span v-if="item.variant"> · {{ item.variant }}</span>
                                · {{ item.has_expiry ? 'FEFO' : 'FIFO' }}
                            </p>
                        </div>

                        <div class="text-right">
                            <p class="text-sm font-bold text-slate-900">
                                {{ item.qty }} pcs × {{ formatCurrency(item.unit_sell_price) }} = {{ formatCurrency(item.subtotal) }}
                            </p>
                            <p v-if="canViewProfit" class="text-xs text-emerald-700">
                                HPP: {{ formatCurrency(item.total_cogs ?? 0) }} · Laba: {{ formatCurrency(item.gross_profit ?? 0) }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Alokasi Batch Terpotong ({{ item.batches.length }} batch)
                        </p>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-xs">
                                <thead>
                                    <tr class="text-left text-slate-500">
                                        <th class="pb-1.5 pr-4">Kode Batch</th>
                                        <th class="pb-1.5 pr-4">Expired Date</th>
                                        <th class="pb-1.5 pr-4 text-right">Qty Dipotong</th>
                                        <th v-if="canViewProfit" class="pb-1.5 pr-4 text-right">Modal / Unit</th>
                                        <th v-if="canViewProfit" class="pb-1.5 text-right">Subtotal HPP</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/70">
                                    <tr v-for="slice in item.batches" :key="slice.id">
                                        <td class="py-1.5 pr-4 font-mono font-semibold text-slate-800">
                                            {{ slice.batch_code }}
                                        </td>
                                        <td class="py-1.5 pr-4 text-slate-600">
                                            {{ slice.expired_date ?? 'Non-Expired' }}
                                        </td>
                                        <td class="py-1.5 pr-4 text-right font-semibold text-slate-900">
                                            {{ slice.qty_deducted }} pcs
                                        </td>
                                        <td v-if="canViewProfit" class="py-1.5 pr-4 text-right text-slate-700">
                                            {{ formatCurrency(slice.unit_cost ?? 0) }}
                                        </td>
                                        <td v-if="canViewProfit" class="py-1.5 text-right font-semibold text-slate-900">
                                            {{ formatCurrency(slice.cogs_subtotal ?? 0) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Void Penjualan -->
        <Modal
            v-model:open="voidModalOpen"
            title="Batalkan (Void) Transaksi Penjualan"
            description="Stok akan dikembalikan secara otomatis tepat ke masing-masing batch asal. Jika batch asal sudah melewati tanggal kedaluwarsa, statusnya akan dikunci sebagai Expired agar tidak terjual kembali."
        >
            <form class="space-y-4" @submit.prevent="submitVoid">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Alasan Pembatalan (Wajib) *</label>
                    <textarea
                        v-model="voidForm.void_reason"
                        rows="3"
                        required
                        minlength="5"
                        placeholder="Jelaskan alasan pembatalan transaksi, misal: pelanggan batal membeli atau salah input barang..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-600 focus:outline-none"
                    />
                    <p v-if="voidForm.errors.void_reason" class="mt-1 text-xs text-rose-600">
                        {{ voidForm.errors.void_reason }}
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="voidModalOpen = false">Tutup</Button>
                    <Button type="submit" variant="destructive" :disabled="voidForm.processing">
                        {{ voidForm.processing ? 'Memproses...' : 'Konfirmasi Void Penjualan' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
