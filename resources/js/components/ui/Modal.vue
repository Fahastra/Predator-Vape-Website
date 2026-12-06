<script setup lang="ts">
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { X } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        maxWidth?: 'md' | 'lg' | '2xl';
    }>(),
    {
        maxWidth: 'lg',
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const widthClass: Record<string, string> = {
    md: 'max-w-md',
    lg: 'max-w-lg',
    '2xl': 'max-w-2xl',
};
</script>

<template>
    <DialogRoot :open="props.open" @update:open="emit('update:open', $event)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px]" />
            <DialogContent
                :class="[
                    'fixed left-1/2 top-1/2 z-50 max-h-[90vh] w-[calc(100%-2rem)] -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl focus:outline-none',
                    widthClass[props.maxWidth],
                ]"
            >
                <div class="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <DialogTitle class="text-lg font-semibold text-slate-900">
                            {{ props.title }}
                        </DialogTitle>
                        <DialogDescription v-if="props.description" class="mt-1 text-sm text-slate-500">
                            {{ props.description }}
                        </DialogDescription>
                    </div>
                    <DialogClose
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    >
                        <X class="h-4 w-4" />
                    </DialogClose>
                </div>

                <slot />
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
