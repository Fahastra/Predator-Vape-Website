<script setup lang="ts">
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const badgeVariants = cva(
    'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset',
    {
        variants: {
            variant: {
                default: 'bg-teal-50 text-teal-700 ring-teal-600/20',
                secondary: 'bg-slate-100 text-slate-700 ring-slate-500/20',
                success: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                warning: 'bg-amber-50 text-amber-800 ring-amber-600/20',
                destructive: 'bg-rose-50 text-rose-700 ring-rose-600/20',
                outline: 'bg-white text-slate-700 ring-slate-300',
            },
        },
        defaultVariants: {
            variant: 'default',
        },
    },
);

type BadgeVariants = VariantProps<typeof badgeVariants>;

const props = withDefaults(
    defineProps<{
        variant?: BadgeVariants['variant'];
        class?: string;
    }>(),
    {
        variant: 'default',
    },
);
</script>

<template>
    <span :class="cn(badgeVariants({ variant: props.variant }), props.class)">
        <slot />
    </span>
</template>
