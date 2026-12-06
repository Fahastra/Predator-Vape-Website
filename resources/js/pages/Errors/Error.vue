<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ShieldAlert } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';
import type { SharedPageProps } from '@/types';

const props = defineProps<{
    status: number;
}>();

const page = usePage<SharedPageProps>();
const hasDashboardAccess = computed(
    () => page.props.auth.user?.role === 'admin' || page.props.auth.user?.role === 'manager',
);

const errorMeta = computed(() => {
    switch (props.status) {
        case 403:
            return {
                title: 'Akses Ditolak',
                description: 'Anda tidak memiliki hak akses (RBAC) untuk membuka halaman atau menjalankan tindakan ini.',
            };
        case 404:
            return {
                title: 'Halaman Tidak Ditemukan',
                description: 'Data atau alamat halaman yang Anda tuju tidak tersedia atau telah dinonaktifkan.',
            };
        case 419:
            return {
                title: 'Sesi Kedaluwarsa',
                description: 'Sesi keamanan formulir telah habis. Silakan muat ulang halaman dan coba lagi.',
            };
        default:
            return {
                title: 'Layanan Tidak Tersedia',
                description: 'Sistem sedang dalam pemeliharaan sementara. Silakan coba beberapa saat lagi.',
            };
    }
});
</script>

<template>
    <Head :title="`${status} — ${errorMeta.title}`" />

    <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4">
        <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                <ShieldAlert class="h-7 w-7" />
            </div>
            <p class="mt-4 font-mono text-sm font-bold text-rose-600">HTTP {{ status }}</p>
            <h1 class="mt-1 text-xl font-bold text-slate-900">{{ errorMeta.title }}</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ errorMeta.description }}</p>

            <div class="mt-6 flex flex-wrap justify-center gap-2.5">
                <Link v-if="hasDashboardAccess" :href="route('dashboard')">
                    <Button>
                        <ArrowLeft class="h-4 w-4" />
                        <span>Kembali ke Dashboard</span>
                    </Button>
                </Link>
                <Link :href="route('catalog.index')">
                    <Button :variant="hasDashboardAccess ? 'outline' : 'default'">
                        <span>Katalog Produk</span>
                    </Button>
                </Link>
            </div>
        </div>
    </div>
</template>
