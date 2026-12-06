<script setup lang="ts">
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Eye, Search, ShieldCheck } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import type { Paginated } from '@/types';

interface DiffRow {
    field: string;
    old: string;
    new: string;
}

interface AuditLogRow {
    id: number;
    created_at: string | null;
    log_name: string;
    event: string;
    description: string;
    causer_name: string;
    causer_email: string | null;
    subject_label: string;
    ip_address: string | null;
    user_agent: string | null;
    has_diff: boolean;
    diff: DiffRow[];
}

const props = defineProps<{
    logs: Paginated<AuditLogRow>;
    logNames: string[];
    events: string[];
    users: Array<{ id: number; name: string; email: string }>;
    filters: {
        search: string;
        log_name: string;
        event: string;
        causer_id: number | null;
        date_from: string;
        date_to: string;
    };
}>();

const state = reactive({
    search: props.filters.search ?? '',
    log_name: props.filters.log_name ?? '',
    event: props.filters.event ?? '',
    causer_id: props.filters.causer_id ? String(props.filters.causer_id) : '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

const selectedLog = ref<AuditLogRow | null>(null);
const diffModalOpen = ref(false);

function applyFilters(): void {
    router.get(
        route('audit.index'),
        {
            search: state.search || undefined,
            log_name: state.log_name || undefined,
            event: state.event || undefined,
            causer_id: state.causer_id || undefined,
            date_from: state.date_from || undefined,
            date_to: state.date_to || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    state.search = '';
    state.log_name = '';
    state.event = '';
    state.causer_id = '';
    state.date_from = '';
    state.date_to = '';
    applyFilters();
}

function inspectLog(log: AuditLogRow): void {
    selectedLog.value = log;
    diffModalOpen.value = true;
}
</script>

<template>
    <Head title="Audit Trail (Log Aktivitas)" />

    <AppLayout title="Riwayat Aktivitas — Audit Trail (Khusus Manager)">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <Badge variant="default">
                            <ShieldCheck class="h-3.5 w-3.5" />
                            Append-Only (Immutable)
                        </Badge>
                        <span class="text-xs text-slate-500">
                            Setiap aksi tambah, ubah, hapus, void, dan login terekam permanen beserta diff perubahan.
                        </span>
                    </div>
                </div>

                <form class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-6" @submit.prevent="applyFilters">
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="state.search"
                            type="search"
                            placeholder="Cari deskripsi aktivitas..."
                            class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>

                    <select
                        v-model="state.log_name"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="">Semua Modul</option>
                        <option v-for="name in logNames" :key="name" :value="name">{{ name }}</option>
                    </select>

                    <select
                        v-model="state.event"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="">Semua Aksi</option>
                        <option v-for="ev in events" :key="ev" :value="ev">{{ ev }}</option>
                    </select>

                    <select
                        v-model="state.causer_id"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    >
                        <option value="">Semua Pengguna</option>
                        <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                    </select>

                    <input
                        v-model="state.date_from"
                        type="date"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        @change="applyFilters"
                    />

                    <div class="flex gap-2">
                        <input
                            v-model="state.date_to"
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
                            <th class="px-5 py-3">Waktu (WIB)</th>
                            <th class="px-5 py-3">Pengguna</th>
                            <th class="px-5 py-3">Modul &amp; Aksi</th>
                            <th class="px-5 py-3">Objek &amp; Deskripsi</th>
                            <th class="px-5 py-3">IP Address</th>
                            <th class="px-5 py-3 text-right">Detail Diff</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">{{ log.created_at }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ log.causer_name }}</p>
                                <p v-if="log.causer_email" class="text-xs text-slate-400">{{ log.causer_email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <div class="flex items-center gap-1.5">
                                    <Badge variant="secondary">{{ log.log_name }}</Badge>
                                    <Badge
                                        :variant="
                                            log.event === 'deleted'
                                                ? 'destructive'
                                                : log.event === 'updated'
                                                  ? 'warning'
                                                  : 'success'
                                        "
                                    >
                                        {{ log.event }}
                                    </Badge>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-800">{{ log.description }}</p>
                                <p class="font-mono text-xs text-slate-400">{{ log.subject_label }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-500">
                                {{ log.ip_address ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <Button size="sm" variant="outline" @click="inspectLog(log)">
                                    <Eye class="h-3.5 w-3.5" />
                                    <span>{{ log.has_diff ? `Diff (${log.diff.length})` : 'Info' }}</span>
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
        </div>

        <!-- Modal Detail & Diff Before vs After -->
        <Modal
            v-model:open="diffModalOpen"
            max-width="2xl"
            title="Detail Log Aktivitas & Perbandingan Nilai (Before vs After)"
        >
            <div v-if="selectedLog" class="space-y-4 text-sm">
                <div class="grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-4 text-xs sm:grid-cols-2">
                    <div>
                        <p class="text-slate-400">Waktu (WIB)</p>
                        <p class="font-semibold text-slate-800">{{ selectedLog.created_at }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400">Pelaku (Causer)</p>
                        <p class="font-semibold text-slate-800">{{ selectedLog.causer_name }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400">Modul / Event / Objek</p>
                        <p class="font-semibold text-slate-800">
                            {{ selectedLog.log_name }} · {{ selectedLog.event }} · {{ selectedLog.subject_label }}
                        </p>
                    </div>
                    <div>
                        <p class="text-slate-400">IP Address</p>
                        <p class="font-mono font-semibold text-slate-800">{{ selectedLog.ip_address ?? '-' }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-slate-400">User Agent</p>
                        <p class="break-all font-mono text-[11px] text-slate-600">{{ selectedLog.user_agent ?? '-' }}</p>
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Perubahan Atribut (Before → After)
                    </p>

                    <div v-if="!selectedLog.has_diff" class="rounded-xl bg-slate-50 p-4 text-xs text-slate-500">
                        Aktivitas ini tidak memiliki diff atribut model (misal: event autentikasi login/logout).
                    </div>

                    <div v-else class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-left font-semibold text-slate-600">
                                <tr>
                                    <th class="px-3.5 py-2.5">Atribut</th>
                                    <th class="px-3.5 py-2.5">Nilai Sebelum (Old)</th>
                                    <th class="px-3.5 py-2.5">Nilai Sesudah (New)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="row in selectedLog.diff" :key="row.field">
                                    <td class="px-3.5 py-2 font-mono font-semibold text-slate-800">{{ row.field }}</td>
                                    <td class="bg-rose-50/50 px-3.5 py-2 font-mono text-rose-700">{{ row.old }}</td>
                                    <td class="bg-emerald-50/50 px-3.5 py-2 font-mono text-emerald-800">{{ row.new }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </Modal>
    </AppLayout>
</template>
