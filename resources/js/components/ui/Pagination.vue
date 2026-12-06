<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types';

defineProps<{
    links: PaginationLink[];
    from?: number | null;
    to?: number | null;
    total?: number;
}>();
</script>

<template>
    <div
        v-if="links.length > 3"
        class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row"
    >
        <p class="text-xs text-slate-500">
            Menampilkan <span class="font-medium text-slate-800">{{ from ?? 0 }}</span> –
            <span class="font-medium text-slate-800">{{ to ?? 0 }}</span> dari
            <span class="font-medium text-slate-800">{{ total ?? 0 }}</span> data
        </p>

        <nav class="flex flex-wrap items-center gap-1">
            <template v-for="(link, idx) in links" :key="idx">
                <span
                    v-if="!link.url"
                    class="rounded-md px-2.5 py-1.5 text-xs text-slate-400"
                    v-html="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    class="rounded-md px-2.5 py-1.5 text-xs font-medium transition"
                    :class="
                        link.active
                            ? 'bg-teal-700 text-white'
                            : 'text-slate-700 hover:bg-slate-100'
                    "
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
