<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bell,
    Check,
    CheckCheck,
    Flame,
    RefreshCw,
    Search,
    ShieldAlert,
} from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { can, formatCurrency } from '@/lib/utils';
import type { Paginated, SharedPageProps } from '@/types';

interface ExpiringBatchRow {
    id: number;
    batch_code: string;
    product_id: number;
    sku: string | null;
    product_name: string | null;
    variant: string | null;
    category_name: string | null;
    expired_date: string | null;
    days_left: number;
    qty_remaining: number;
    unit_cost: number;
    at_risk_value: number;
    status: string;
    status_label: string;
    tier: 'expired' | '1_month' | '3_months' | '6_months';
    tier_label: string;
    recommendation: string;
    can_write_off: boolean;
}

interface ExpiryNotificationRow {
    id: string;
    title: string;
    message: string;
    batch_code: string | null;
    product_id: number | null;
    tier: string;
    is_expired: boolean;
    read_at: string | null;
    is_read: boolean;
    created_at: string | null;
}

const props = defineProps<{
    batches: Paginated<ExpiringBatchRow>;
    summary: {
        expired: number;
        '1_month': number;
        '3_months': number;
        '6_months': number;
        total_at_risk_value: number;
        expired_value: number;
    };
    notifications: ExpiryNotificationRow[];
    filters: {
        tier: string;
        search: string;
    };
}>();

const page = usePage<SharedPageProps>();
const canAct = computed(() => can(page.props.auth.user, 'adjustments.create'));

const filterState = reactive({
    tier: props.filters.tier ?? 'all',
    search: props.filters.search ?? '',
});

const scanning = ref(false);
const writeOffModalOpen = ref(false);
const targetBatch = ref<ExpiringBatchRow | null>(null);

const writeOffForm = useForm({
    product_batch_id: '' as string | number,
    notes: '',
});

const unreadCount = computed(() => props.notifications.filter((n) => !n.is_read).length);

function applyFilters(tierOverride?: string): void {
    if (tierOverride !== undefined) {
        filterState.tier = filterState.tier === tierOverride ? 'all' : tierOverride;
    }

    router.get(
        route('inventory.expiry.index'),
        {
            tier: filterState.tier !== 'all' ? filterState.tier : undefined,
            search: filterState.search || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function triggerScan(): void {
    scanning.value = true;
    router.post(
        route('inventory.expiry.scan'),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                scanning.value = false;
            },
        },
    );
}

function openWriteOff(batch: ExpiringBatchRow): void {
    targetBatch.value = batch;
    writeOffForm.product_batch_id = batch.id;
    writeOffForm.notes = `Pemusnahan fisik barang kedaluwarsa (Exp: ${batch.expired_date ?? '-'}).`;
    writeOffForm.clearErrors();
    writeOffModalOpen.value = true;
}

function submitWriteOff(): void {
    writeOffForm.post(route('inventory.adjustments.write-off'), {
        preserveScroll: true,
        onSuccess: () => {
            writeOffModalOpen.value = false;
            targetBatch.value = null;
        },
    });
}

function markRead(id: string): void {
    router.post(route('inventory.notifications.read', id), {}, { preserveScroll: true });
}

function markAllRead(): void {
    router.post(route('inventory.notifications.read-all'), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Monitoring Kedaluwarsa 6 Bulan" />

    <AppLayout title="Monitoring Kedaluwarsa (Horizon 6 Bulan) & Notifikasi">
        <!-- Ringkasan Tier Eskalasi -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <button
                type="button"
                class="rounded-2xl border p-4 text-left transition cursor-pointer"
                :class="
                    filterState.tier === 'expired'
                        ? 'border-rose-500 bg-rose-50 ring-1 ring-rose-500'
                        : 'border-rose-200 bg-white hover:border-rose-300'
                "
                @click="applyFilters('expired')"
            >
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Sudah Expired (Blokir)</p>
                <p class="mt-2 text-2xl font-bold text-rose-700">{{ summary.expired }} batch</p>
                <p class="mt-1 text-xs text-rose-600/90">Nilai: {{ formatCurrency(summary.expired_value) }}</p>
            </button>

            <button
                type="button"
                class="rounded-2xl border p-4 text-left transition cursor-pointer"
                :class="
                    filterState.tier === '1_month'
                        ? 'border-rose-400 bg-rose-50/70 ring-1 ring-rose-400'
                        : 'border-slate-200 bg-white hover:border-rose-300'
                "
                @click="applyFilters('1_month')"
            >
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Kritis (1–30 Hari)</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ summary['1_month'] }} batch</p>
                <p class="mt-1 text-xs text-slate-500">Prioritas penjualan segera</p>
            </button>

            <button
                type="button"
                class="rounded-2xl border p-4 text-left transition cursor-pointer"
                :class="
                    filterState.tier === '3_months'
                        ? 'border-amber-500 bg-amber-50 ring-1 ring-amber-500'
                        : 'border-slate-200 bg-white hover:border-amber-300'
                "
                @click="applyFilters('3_months')"
            >
                <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Medium (31–90 Hari)</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ summary['3_months'] }} batch</p>
                <p class="mt-1 text-xs text-slate-500">Rekomendasi promo / bundling</p>
            </button>

            <button
                type="button"
                class="rounded-2xl border p-4 text-left transition cursor-pointer"
                :class="
                    filterState.tier === '6_months'
                        ? 'border-teal-500 bg-teal-50 ring-1 ring-teal-500'
                        : 'border-slate-200 bg-white hover:border-teal-300'
                "
                @click="applyFilters('6_months')"
            >
                <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">Warning (91–180 Hari)</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ summary['6_months'] }} batch</p>
                <p class="mt-1 text-xs text-slate-500">Pantau pergerakan FEFO</p>
            </button>

            <div class="rounded-2xl border border-slate-200 bg-slate-900 p-4 text-white">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Total Modal Berisiko (≤ 6 Bln)</p>
                <p class="mt-2 text-xl font-bold text-amber-300">{{ formatCurrency(summary.total_at_risk_value) }}</p>
                <div class="mt-2.5">
                    <Button
                        v-if="canAct"
                        size="sm"
                        variant="secondary"
                        class="w-full"
                        :disabled="scanning"
                        @click="triggerScan"
                    >
                        <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': scanning }" />
                        <span>{{ scanning ? 'Memindai...' : 'Pindai Alert Sekarang' }}</span>
                    </Button>
                    <p v-else class="text-[11px] text-slate-400">Scheduler otomatis: 08:00 WIB</p>
                </div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
            <!-- Daftar Live Batch <= 6 Bulan -->
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs xl:col-span-8">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                            <ShieldAlert class="h-4 w-4 text-amber-600" />
                            <span>Daftar Batch Horizon ≤ 6 Bulan</span>
                        </h2>
                        <p class="text-xs text-slate-500">
                            Menampilkan seluruh batch aktif/expired berkedaluwarsa dalam 180 hari ke depan.
                        </p>
                    </div>

                    <form class="flex gap-2" @submit.prevent="applyFilters()">
                        <div class="relative">
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="filterState.search"
                                type="search"
                                placeholder="Cari batch / produk..."
                                class="w-48 rounded-lg border border-slate-300 py-1.5 pl-9 pr-3 text-xs focus:border-teal-600 focus:outline-none"
                            />
                        </div>
                        <Button v-if="filterState.tier !== 'all'" size="sm" variant="outline" @click="applyFilters('all')">
                            Reset Tier
                        </Button>
                    </form>
                </div>

                <div v-if="batches.data.length === 0" class="p-12 text-center text-sm text-slate-500">
                    Tidak ada batch dalam filter kedaluwarsa ini.
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Produk & Batch</th>
                                <th class="px-5 py-3">Expired / Sisa Hari</th>
                                <th class="px-5 py-3 text-right">Sisa & Nilai Modal</th>
                                <th class="px-5 py-3">Rekomendasi</th>
                                <th v-if="canAct" class="px-5 py-3 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="b in batches.data" :key="b.id" class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <Link
                                        :href="route('master.products.show', b.product_id)"
                                        class="font-semibold text-slate-900 hover:text-teal-700"
                                    >
                                        {{ b.product_name }}
                                    </Link>
                                    <p class="font-mono text-xs text-slate-500">{{ b.batch_code }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <p class="font-medium text-slate-800">{{ b.expired_date }}</p>
                                    <Badge
                                        :variant="
                                            b.tier === 'expired' || b.tier === '1_month'
                                                ? 'destructive'
                                                : b.tier === '3_months'
                                                  ? 'warning'
                                                  : 'default'
                                        "
                                    >
                                        {{ b.days_left <= 0 ? 'Sudah Expired' : `${b.days_left} hari lagi` }}
                                    </Badge>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <p class="font-bold text-slate-900">{{ b.qty_remaining }} pcs</p>
                                    <p class="text-xs text-slate-500">{{ formatCurrency(b.at_risk_value) }}</p>
                                </td>
                                <td class="max-w-xs px-5 py-3.5 text-xs text-slate-600">
                                    {{ b.recommendation }}
                                </td>
                                <td v-if="canAct" class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <Button
                                        v-if="b.can_write_off"
                                        size="sm"
                                        variant="destructive"
                                        @click="openWriteOff(b)"
                                    >
                                        <Flame class="h-3.5 w-3.5" />
                                        <span>Write-Off</span>
                                    </Button>
                                    <span v-else class="text-xs text-slate-400">Aktif FEFO</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="batches.links" :from="batches.from" :to="batches.to" :total="batches.total" />
            </div>

            <!-- Panel Feed Notifikasi Database -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs xl:col-span-4">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                            <Bell class="h-4 w-4 text-teal-700" />
                            <span>Notifikasi Anda</span>
                        </h2>
                        <p class="text-xs text-slate-500">{{ unreadCount }} belum dibaca</p>
                    </div>
                    <Button v-if="unreadCount > 0" size="sm" variant="outline" @click="markAllRead">
                        <CheckCheck class="h-3.5 w-3.5" />
                        <span>Baca Semua</span>
                    </Button>
                </div>

                <div v-if="notifications.length === 0" class="py-10 text-center text-xs text-slate-500">
                    Belum ada notifikasi kedaluwarsa masuk.<br />
                    Scheduler berjalan harian pukul 08:00 WIB atau klik "Pindai Alert Sekarang".
                </div>

                <ul v-else class="mt-3 max-h-[540px] space-y-2.5 overflow-y-auto pr-1">
                    <li
                        v-for="n in notifications"
                        :key="n.id"
                        class="rounded-xl border p-3.5 text-xs transition"
                        :class="
                            !n.is_read
                                ? n.is_expired
                                    ? 'border-rose-200 bg-rose-50/70'
                                    : 'border-amber-200 bg-amber-50/70'
                                : 'border-slate-200 bg-white opacity-75'
                        "
                    >
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-bold text-slate-900">{{ n.title }}</p>
                            <span
                                v-if="!n.is_read"
                                class="mt-1 h-2 w-2 shrink-0 rounded-full"
                                :class="n.is_expired ? 'bg-rose-600' : 'bg-amber-500'"
                            />
                        </div>
                        <p class="mt-1 leading-relaxed text-slate-600">{{ n.message }}</p>
                        <div class="mt-2.5 flex items-center justify-between text-[11px] text-slate-500">
                            <span>{{ n.created_at }} WIB</span>
                            <button
                                v-if="!n.is_read"
                                type="button"
                                class="inline-flex items-center gap-1 font-semibold text-teal-700 hover:underline cursor-pointer"
                                @click="markRead(n.id)"
                            >
                                <Check class="h-3 w-3" />
                                <span>Tandai Dibaca</span>
                            </button>
                            <span v-else class="text-slate-400">Dibaca</span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Modal Konfirmasi Expired Write-Off -->
        <Modal
            v-model:open="writeOffModalOpen"
            title="Konfirmasi Pemusnahan Barang Kedaluwarsa (Expired Write-Off)"
            description="Seluruh sisa stok pada batch ini akan dinolkan, status diubah menjadi Written-Off, dan kerugian modalnya dicatat ke Laporan Laba Rugi."
        >
            <form v-if="targetBatch" class="space-y-4" @submit.prevent="submitWriteOff">
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-900">
                    <p class="flex items-center gap-1.5 font-bold">
                        <AlertTriangle class="h-4 w-4 text-rose-600" />
                        <span>{{ targetBatch.product_name }} ({{ targetBatch.batch_code }})</span>
                    </p>
                    <p class="mt-1">
                        Expired: <strong>{{ targetBatch.expired_date }}</strong> · Jumlah dimusnahkan:
                        <strong>{{ targetBatch.qty_remaining }} pcs</strong> · Kerugian Modal:
                        <strong>{{ formatCurrency(targetBatch.at_risk_value) }}</strong>
                    </p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Berita Acara / Alasan Pemusnahan *</label>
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
