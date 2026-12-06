<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { AlertCircle, ArrowLeft, Ban, Layers } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import { can, formatCurrency } from '@/lib/utils';
import type { SharedPageProps } from '@/types';

interface PurchaseDetail {
    id: number;
    invoice_number: string;
    supplier_invoice_ref: string | null;
    purchase_date: string | null;
    paid_at: string | null;
    total_amount: number;
    payment_method: string;
    payment_status: string;
    payment_status_label: string;
    status: 'completed' | 'voided';
    status_label: string;
    voided_at: string | null;
    void_reason: string | null;
    notes: string | null;
    supplier: {
        code: string;
        name: string;
        phone: string;
        contact_person: string | null;
    } | null;
    user_name: string | null;
    can_void: boolean;
    items: Array<{
        id: number;
        product_id: number;
        sku: string | null;
        product_name: string | null;
        variant: string | null;
        has_expiry: boolean;
        batch_code: string;
        expired_date: string | null;
        days_left: number | null;
        qty: number;
        qty_remaining: number;
        batch_status: string | null;
        batch_status_label: string | null;
        unit_cost: number;
        subtotal: number;
    }>;
}

const props = defineProps<{
    purchase: PurchaseDetail;
}>();

const page = usePage<SharedPageProps>();
const canVoidPermission = computed(() => can(page.props.auth.user, 'purchases.void'));

const voidModalOpen = ref(false);
const voidForm = useForm({
    void_reason: '',
});

function submitVoid(): void {
    voidForm.post(route('inventory.purchases.void', props.purchase.id), {
        onSuccess: () => {
            voidModalOpen.value = false;
            voidForm.reset();
        },
    });
}
</script>

<template>
    <Head :title="`Pembelian ${purchase.invoice_number}`" />

    <AppLayout title="Detail Transaksi Pembelian">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                :href="route('inventory.purchases.index')"
                class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-teal-700"
            >
                <ArrowLeft class="h-4 w-4" />
                <span>Kembali ke Daftar Pembelian</span>
            </Link>

            <div v-if="canVoidPermission && purchase.status === 'completed'" class="flex items-center gap-2">
                <Button v-if="purchase.can_void" variant="destructive" size="sm" @click="voidModalOpen = true">
                    <Ban class="h-4 w-4" />
                    <span>Batalkan (Void) Pembelian</span>
                </Button>
                <span
                    v-else
                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs text-slate-600"
                >
                    <AlertCircle class="h-3.5 w-3.5 text-slate-500" />
                    <span>Void dikunci: sebagian/seluruh batch telah terpakai</span>
                </span>
            </div>
        </div>

        <!-- Void Banner -->
        <div
            v-if="purchase.status === 'voided'"
            class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"
        >
            <p class="font-bold">Transaksi Pembelian Dibatalkan (Void) pada {{ purchase.voided_at }}</p>
            <p class="mt-1 text-xs">Alasan: {{ purchase.void_reason }}</p>
        </div>

        <!-- Invoice Header -->
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-lg font-bold text-slate-900">{{ purchase.invoice_number }}</span>
                        <Badge :variant="purchase.status === 'completed' ? 'default' : 'destructive'">
                            {{ purchase.status_label }}
                        </Badge>
                        <Badge variant="success">{{ purchase.payment_method }} · {{ purchase.payment_status_label }}</Badge>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Tanggal Pembelian: {{ purchase.purchase_date }} · Dicatat oleh {{ purchase.user_name }}
                        <span v-if="purchase.supplier_invoice_ref"> · Ref Supplier: {{ purchase.supplier_invoice_ref }}</span>
                    </p>
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-xs font-medium text-slate-500">Total Pembelian</p>
                    <p class="text-2xl font-bold text-teal-700">{{ formatCurrency(purchase.total_amount) }}</p>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pemasok (Supplier)</p>
                    <p class="mt-1 text-sm font-bold text-slate-900">{{ purchase.supplier?.name }}</p>
                    <p class="text-xs text-slate-500">
                        {{ purchase.supplier?.code }} · {{ purchase.supplier?.phone }}
                        <span v-if="purchase.supplier?.contact_person"> (PIC: {{ purchase.supplier.contact_person }})</span>
                    </p>
                </div>
                <div v-if="purchase.notes">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Catatan</p>
                    <p class="mt-1 text-sm text-slate-700">{{ purchase.notes }}</p>
                </div>
            </div>
        </div>

        <!-- Items & Batches -->
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                    <Layers class="h-4 w-4 text-teal-700" />
                    <span>Rincian Item & Batch Stok Terbentuk</span>
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Produk</th>
                            <th class="px-5 py-3">Kode Batch</th>
                            <th class="px-5 py-3">Expired Date</th>
                            <th class="px-5 py-3 text-right">Qty Masuk / Sisa</th>
                            <th class="px-5 py-3 text-right">Modal (Unit Cost)</th>
                            <th class="px-5 py-3 text-right">Subtotal</th>
                            <th class="px-5 py-3">Status Batch</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in purchase.items" :key="item.id">
                            <td class="px-5 py-3.5">
                                <Link
                                    :href="route('master.products.show', item.product_id)"
                                    class="font-semibold text-slate-900 hover:text-teal-700"
                                >
                                    {{ item.product_name }}
                                </Link>
                                <p class="text-xs text-slate-500">
                                    <span class="font-mono">{{ item.sku }}</span>
                                    <span v-if="item.variant"> · {{ item.variant }}</span>
                                </p>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-800">{{ item.batch_code }}</td>
                            <td class="px-5 py-3.5">
                                <template v-if="item.expired_date">
                                    <span class="font-medium text-slate-800">{{ item.expired_date }}</span>
                                    <span
                                        v-if="item.days_left !== null"
                                        class="ml-1 text-xs"
                                        :class="item.days_left <= 0 ? 'font-semibold text-rose-600' : item.days_left <= 180 ? 'font-semibold text-amber-700' : 'text-slate-500'"
                                    >
                                        ({{ item.days_left <= 0 ? 'Lewat' : `${item.days_left} hari` }})
                                    </span>
                                </template>
                                <span v-else class="text-slate-400">Non-Expired</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="font-semibold text-slate-900">{{ item.qty }}</span>
                                <span class="text-xs text-slate-500"> (sisa {{ item.qty_remaining }})</span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700">{{ formatCurrency(item.unit_cost) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">{{ formatCurrency(item.subtotal) }}</td>
                            <td class="px-5 py-3.5">
                                <Badge
                                    :variant="
                                        item.batch_status === 'active'
                                            ? 'success'
                                            : item.batch_status === 'voided' || item.batch_status === 'expired'
                                              ? 'destructive'
                                              : 'secondary'
                                    "
                                >
                                    {{ item.batch_status_label }}
                                </Badge>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Void Pembelian -->
        <Modal
            v-model:open="voidModalOpen"
            title="Batalkan (Void) Transaksi Pembelian"
            description="Seluruh batch hasil pembelian ini akan dinonaktifkan (sisa menjadi 0) dan dicatat ke riwayat mutasi stok serta audit trail."
        >
            <form class="space-y-4" @submit.prevent="submitVoid">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Alasan Pembatalan (Wajib) *</label>
                    <textarea
                        v-model="voidForm.void_reason"
                        rows="3"
                        required
                        minlength="5"
                        placeholder="Jelaskan alasan pembatalan, misal: salah input harga beli atau salah pilih supplier..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-600 focus:outline-none"
                    />
                    <p v-if="voidForm.errors.void_reason" class="mt-1 text-xs text-rose-600">
                        {{ voidForm.errors.void_reason }}
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="voidModalOpen = false">Tutup</Button>
                    <Button type="submit" variant="destructive" :disabled="voidForm.processing">
                        {{ voidForm.processing ? 'Memproses...' : 'Konfirmasi Void Pembelian' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
