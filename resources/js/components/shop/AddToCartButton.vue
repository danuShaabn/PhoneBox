<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ShoppingBag } from 'lucide-vue-next';
import { ref } from 'vue';

const props = withDefaults(
    defineProps<{
        productId: number;
        stock: number;
        quantity?: number;
        /** `true`: buton mic, pentru carduri („În coș”). */
        compact?: boolean;
    }>(),
    { quantity: 1, compact: false },
);

const processing = ref(false);

function add() {
    router.post(
        `/cos/${props.productId}`,
        { quantity: props.quantity },
        {
            preserveScroll: true,
            onStart: () => (processing.value = true),
            onFinish: () => (processing.value = false),
        },
    );
}
</script>

<template>
    <button
        type="button"
        :disabled="stock === 0 || processing"
        class="flex items-center justify-center gap-2 rounded-full bg-accent font-medium text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:bg-black/10 disabled:text-ink-muted"
        :class="compact ? 'px-3 py-2 text-sm' : 'px-6 py-3'"
        @click="add"
    >
        <ShoppingBag :class="compact ? 'size-4' : 'size-5'" />
        <template v-if="stock === 0">Stoc epuizat</template>
        <template v-else-if="compact">În coș</template>
        <template v-else>Adaugă în coș</template>
    </button>
</template>
