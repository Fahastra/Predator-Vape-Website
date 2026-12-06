<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { can } from '@/lib/utils';
import type { Paginated, SharedPageProps, Supplier } from '@/types';

const props = defineProps<{
    suppliers: Paginated<Supplier>;
    filters: { search: string };
}>();

const page = usePage<SharedPageProps>();
const canManage = computed(() => can(page.props.auth.user, 'suppliers.manage'));

const search = ref(props.filters.search ?? '');
const modalOpen = ref(false);
const editing = ref<Supplier | null>(null);

const form = useForm({
    code: '',
    name: '',
    contact_person: '',
    phone: '',
    email: '',
    address: '',
    notes: '',
    is_active: true,
});

function applySearch(): void {
    router.get(
        route('master.suppliers.index'),
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
}

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.is_active = true;
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(supplier: Supplier): void {
    editing.value = supplier;
    form.code = supplier.code;
    form.name = supplier.name;
    form.contact_person = supplier.contact_person ?? '';
    form.phone = supplier.phone;
    form.email = supplier.email ?? '';
    form.address = supplier.address ?? '';
    form.notes = supplier.notes ?? '';
    form.is_active = supplier.is_active;
    form.clearErrors();
    modalOpen.value = true;
}

function submit(): void {
    if (editing.value) {
        form.put(route('master.suppliers.update', editing.value.id), {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('master.suppliers.store'), {
            onSuccess: () => {
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function destroy(supplier: Supplier): void {
    if (!confirm(`Hapus (soft delete) supplier "${supplier.name}"?`)) return;
    router.delete(route('master.suppliers.destroy', supplier.id));
}
</script>

<template>
    <Head title="Master Supplier" />

    <AppLayout title="Master Supplier (Pemasok)">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center">
                <form class="relative w-full sm:max-w-xs" @submit.prevent="applySearch">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari kode, nama, PIC, telepon..."
                        class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                    />
                </form>

                <Button v-if="canManage" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    <span>Tambah Supplier</span>
                </Button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode & Nama</th>
                            <th class="px-5 py-3">PIC & Kontak</th>
                            <th class="px-5 py-3">Alamat</th>
                            <th class="px-5 py-3">Status</th>
                            <th v-if="canManage" class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="supplier in suppliers.data" :key="supplier.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ supplier.name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ supplier.code }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-slate-800">{{ supplier.contact_person || '—' }}</p>
                                <p class="text-xs text-slate-500">{{ supplier.phone }} <span v-if="supplier.email">· {{ supplier.email }}</span></p>
                            </td>
                            <td class="max-w-xs truncate px-5 py-3.5 text-slate-500">{{ supplier.address || '—' }}</td>
                            <td class="px-5 py-3.5">
                                <Badge :variant="supplier.is_active ? 'success' : 'secondary'">
                                    {{ supplier.is_active ? 'Aktif' : 'Nonaktif' }}
                                </Badge>
                            </td>
                            <td v-if="canManage" class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <Button variant="ghost" size="icon" @click="openEdit(supplier)">
                                        <Pencil class="h-4 w-4 text-slate-600" />
                                    </Button>
                                    <Button variant="ghost" size="icon" @click="destroy(supplier)">
                                        <Trash2 class="h-4 w-4 text-rose-600" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                :links="suppliers.links"
                :from="suppliers.from"
                :to="suppliers.to"
                :total="suppliers.total"
            />
        </div>

        <Modal v-model:open="modalOpen" :title="editing ? 'Edit Supplier' : 'Tambah Supplier Baru'">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Kode Supplier *</label>
                        <input
                            v-model="form.code"
                            type="text"
                            required
                            placeholder="SUP-0003"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.code" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Supplier *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Contact Person (PIC)</label>
                        <input
                            v-model="form.contact_person"
                            type="text"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">No. Telepon / WA *</label>
                        <input
                            v-model="form.phone"
                            type="text"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                        />
                        <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Email</label>
                    <input
                        v-model="form.email"
                        type="email"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Alamat</label>
                    <textarea
                        v-model="form.address"
                        rows="2"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Catatan</label>
                    <textarea
                        v-model="form.notes"
                        rows="2"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none"
                    />
                </div>

                <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-700" />
                    <span>Supplier aktif</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="modalOpen = false">Batal</Button>
                    <Button type="submit" :disabled="form.processing">Simpan</Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
