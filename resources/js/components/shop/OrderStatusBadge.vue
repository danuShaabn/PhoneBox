<script setup lang="ts">
import type { OrderStatus } from '@/types';

defineProps<{
    status: OrderStatus;
    label: string;
}>();

/** Fiecare status are culoarea lui. */
const colors: Record<OrderStatus, string> = {
    new: 'bg-lavender text-accent',
    confirmed: 'bg-sky text-sky-800 dark:text-sky-300',
    shipped: 'bg-peach text-orange-800 dark:text-orange-300',
    delivered: 'bg-mint text-green-800 dark:text-green-300',
    cancelled: 'bg-rose text-rose-ink',
};
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-bold"
        :class="colors[status]"
    >
        <span class="size-1.5 rounded-full bg-current" />
        {{ label }}
    </span>
</template>
