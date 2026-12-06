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
import type { Category, Paginated, SharedPageProps } from '@/types';

const props = defineProps<{
    categories: Paginated<Category>;
    filters: { search: string };
}>();

const page = usePage<SharedPageProps>();
const canManage = computed(() => can(page.props.auth.user, 'categories.manage'));

const search = ref(props.filters.search ?? '');
const modalOpen = ref(false);
const editing = ref<Category | null>(null);

const form = useForm({
    name: '',
    default_has_expiry: false,
    description: '',
});

function applySearch(): void {
    router.get(
        route('master.categories.index'),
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

function openEdit(category: Category): void {
    editing.value = category;
    form.name = category.name;
    form.default_has_expiry = category.default_has_expiry;
    form.description = category.description ?? '';
    form.clearErrors();
    modalOpen.value = true;
}

function submit(): void {
    if (editing.value) {
        form.put(route('master.categories.update', editing.value.id), {
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('master.categories.store'), {
            onSuccess: () => {
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function destroy(category: Category): void {
    if (!confirm(`Hapus kategori "${category.name}"?`)) return;
    router.delete(route('master.categories.destroy', category.id));
}
</script>

<template>
    <Head title="Master Kategori" />

    <AppLayout title="Master Kategori Produk">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center">
                <form class="relative w-full sm:max-w-xs" @submit.prevent="applySearch">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari kategori..."
                        class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                    />
                </form>

                <Button v-if="canManage" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    <span>Tambah Kategori</span>
                </Button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama Kategori</th>
                            <th class="px-5 py-3">Default Kedaluwarsa (FEFO)</th>
                            <th class="px-5 py-3">Jumlah Produk</th>
                            <th class="px-5 py-3">Keterangan</th>
                            <th v-if="canManage" class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="category in categories.data" :key="category.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ category.name }}</td>
                            <td class="px-5 py-3.5">
                                <Badge :variant="category.default_has_expiry ? 'warning' : 'secondary'">
                                    {{ category.default_has_expiry ? 'Ya — Memiliki Expired (FEFO)' : 'Tidak (FIFO)' }}
                                </Badge>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ category.products_count ?? 0 }} produk</td>
                            <td class="px-5 py-3.5 text-slate-500">{{ category.description || '—' }}</td>
                            <td v-if="canManage" class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <Button variant="ghost" size="icon" @click="openEdit(category)">
                                        <Pencil class="h-4 w-4 text-slate-600" />
                                    </Button>
                                    <Button variant="ghost" size="icon" @click="destroy(category)">
                                        <Trash2 class="h-4 w-4 text-rose-600" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                :links="categories.links"
                :from="categories.from"
                :to="categories.to"
                :total="categories.total"
            />
        </div>

        <Modal
            v-model:open="modalOpen"
            :title="editing ? 'Edit Kategori' : 'Tambah Kategori Baru'"
            description="Nilai default kedaluwarsa otomatis mengisi form produk baru dan tetap dapat di-override per produk."
        >
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Kategori</label>
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                </div>

                <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
                    <input
                        v-model="form.default_has_expiry"
                        type="checkbox"
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
                    />
                    <span>
                        <span class="block font-semibold text-slate-800">Default Memiliki Tanggal Kedaluwarsa (FEFO)</span>
                        <span class="block text-xs text-slate-500">Aktifkan untuk kategori produk konsumsi seperti Liquid.</span>
                    </span>
                </label>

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
