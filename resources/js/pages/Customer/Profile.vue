<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import StorefrontLayout from '@/layouts/StorefrontLayout.vue';
import Button from '@/components/ui/Button.vue';
import Badge from '@/components/ui/Badge.vue';
import { formatCurrency } from '@/lib/utils';

const props = defineProps<{
    profile: {
        name: string;
        email: string;
        phone: string | null;
        address: string | null;
        code: string | null;
    };
    recentSales: Array<{
        id: number;
        invoice_number: string;
        sale_date: string | null;
        total_amount: number;
        payment_status: string;
        items_count: number;
    }>;
}>();

const form = useForm({
    name: props.profile.name,
    phone: props.profile.phone ?? '',
    address: props.profile.address ?? '',
});

function submit(): void {
    form.put(route('customer.profile.update'));
}
</script>

<template>
    <Head title="Profil Pelanggan" />

    <StorefrontLayout>
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-5">
                <div class="flex items-center justify-between">
                    <h1 class="text-lg font-bold text-slate-900">Profil Pelanggan</h1>
                    <Badge v-if="profile.code" variant="outline">{{ profile.code }}</Badge>
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ profile.email }}</p>

                <form class="mt-5 space-y-4" @submit.prevent="submit">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">No. HP / WhatsApp</label>
                        <input
                            v-model="form.phone"
                            type="text"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        />
                        <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Alamat</label>
                        <textarea
                            v-model="form.address"
                            rows="3"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                        />
                    </div>

                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </Button>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-7">
                <h2 class="text-lg font-bold text-slate-900">Riwayat Belanja Offline</h2>
                <p class="mt-1 text-xs text-slate-500">Daftar transaksi tunai (Paid) yang tercatat atas akun Anda.</p>

                <div v-if="recentSales.length === 0" class="mt-6 rounded-xl bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Belum ada riwayat transaksi tercatat.
                </div>

                <div v-else class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-2.5 pr-4">Invoice</th>
                                <th class="py-2.5 pr-4">Tanggal</th>
                                <th class="py-2.5 pr-4">Item</th>
                                <th class="py-2.5 pr-4">Total</th>
                                <th class="py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="sale in recentSales" :key="sale.id">
                                <td class="py-3 pr-4 font-mono text-xs font-semibold text-slate-800">{{ sale.invoice_number }}</td>
                                <td class="py-3 pr-4 text-slate-600">{{ sale.sale_date }}</td>
                                <td class="py-3 pr-4 text-slate-600">{{ sale.items_count }} pcs</td>
                                <td class="py-3 pr-4 font-semibold text-slate-900">{{ formatCurrency(sale.total_amount) }}</td>
                                <td class="py-3">
                                    <Badge variant="success">{{ sale.payment_status }}</Badge>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
