<script setup lang="ts">
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 rounded-lg text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 cursor-pointer',
    {
        variants: {
            variant: {
                default: 'bg-teal-700 text-white hover:bg-teal-800 shadow-xs',
                secondary: 'bg-slate-100 text-slate-900 hover:bg-slate-200',
                outline: 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50',
                ghost: 'text-slate-700 hover:bg-slate-100',
                destructive: 'bg-rose-600 text-white hover:bg-rose-700 shadow-xs',
            },
            size: {
                sm: 'h-8 px-3 text-xs',
                default: 'h-9 px-4 py-2',
                lg: 'h-11 px-6 text-sm',
                icon: 'h-9 w-9',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

type ButtonVariants = VariantProps<typeof buttonVariants>;

interface Props {
    variant?: ButtonVariants['variant'];
    size?: ButtonVariants['size'];
    type?: 'button' | 'submit' | 'reset';
    disabled?: boolean;
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    type: 'button',
    variant: 'default',
    size: 'default',
    disabled: false,
});
</script>

<template>
    <button
        :type="props.type"
        :disabled="props.disabled"
        :class="cn(buttonVariants({ variant: props.variant, size: props.size }), props.class)"
    >
        <slot />
    </button>
</template>
