<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import Pagination from '@/components/ui/Pagination.vue';
import { can } from '@/lib/utils';
import type { Brand, Paginated, SharedPageProps } from '@/types';

const props = defineProps<{
    brands: Paginated<Brand>;
    filters: { search: string };
}>();

const page = usePage<SharedPageProps>();
const canManage = computed(() => can(page.props.auth.user, 'brands.manage'));

const search = ref(props.filters.search ?? '');
const modalOpen = ref(false);
const editing = ref<Brand | null>(null);

const form = useForm({
    name: '',
    description: '',
});

function applySearch(): void {
    router.get(
        route('master.brands.index'),
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
}

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(brand: Brand): void {
    editing.value = brand;
    form.name = brand.name;
    form.description = brand.description ?? '';
    form.clearErrors();
    modalOpen.value = true;
}

function submit(): void {
    if (editing.value) {
        form.put(route('master.brands.update', editing.value.id), {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('master.brands.store'), {
            onSuccess: () => {
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function destroy(brand: Brand): void {
    if (!confirm(`Hapus merek "${brand.name}"?`)) return;
    router.delete(route('master.brands.destroy', brand.id));
}
</script>

<template>
    <Head title="Master Merek" />

    <AppLayout title="Master Merek (Brand)">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center">
                <form class="relative w-full sm:max-w-xs" @submit.prevent="applySearch">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari merek..."
                        class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                    />
                </form>

                <Button v-if="canManage" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    <span>Tambah Merek</span>
                </Button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama Merek</th>
                            <th class="px-5 py-3">Slug</th>
                            <th class="px-5 py-3">Jumlah Produk</th>
                            <th class="px-5 py-3">Keterangan</th>
                            <th v-if="canManage" class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="brand in brands.data" :key="brand.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ brand.name }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ brand.slug }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ brand.products_count ?? 0 }} produk</td>
                            <td class="px-5 py-3.5 text-slate-500">{{ brand.description || '—' }}</td>
                            <td v-if="canManage" class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <Button variant="ghost" size="icon" @click="openEdit(brand)">
                                        <Pencil class="h-4 w-4 text-slate-600" />
                                    </Button>
                                    <Button variant="ghost" size="icon" @click="destroy(brand)">
                                        <Trash2 class="h-4 w-4 text-rose-600" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="brands.links" :from="brands.from" :to="brands.to" :total="brands.total" />
        </div>

        <Modal v-model:open="modalOpen" :title="editing ? 'Edit Merek' : 'Tambah Merek Baru'">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Merek</label>
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan</label>
                    <textarea
                        v-model="form.description"
                        rows="3"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="outline" @click="modalOpen = false">Batal</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
