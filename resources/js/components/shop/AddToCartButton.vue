<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check, ShoppingBag } from 'lucide-vue-next';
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

const page = usePage();
const processing = ref(false);
// după adăugare, butonul arată o bifă timp de o secundă (confirmare vizuală)
const added = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

function add() {
    router.post(
        `/cos/${props.productId}`,
        { quantity: props.quantity },
        {
            preserveScroll: true,
            onStart: () => (processing.value = true),
            onFinish: () => (processing.value = false),
            onSuccess: () => {
                if (page.props.flash.error) {
                    return; // de exemplu „Avem doar 3 bucăți în stoc”: mesajul apare în toast
                }

                added.value = true;
                clearTimeout(timer);
                timer = setTimeout(() => (added.value = false), 1200);
            },
        },
    );
}
</script>

<template>
    <button
        type="button"
        :disabled="stock === 0 || processing"
        class="flex press items-center justify-center gap-2 rounded-full font-medium disabled:cursor-not-allowed"
        :class="[
            compact ? 'px-3 py-2 text-sm' : 'px-6 py-3',
            stock === 0
                ? 'bg-ink/10 text-ink-muted'
                : added
                  ? 'bg-green-600 text-white'
                  : 'bg-accent text-on-accent hover:opacity-90',
        ]"
        @click="add"
    >
        <Check v-if="added" :class="compact ? 'size-4' : 'size-5'" />
        <ShoppingBag v-else :class="compact ? 'size-4' : 'size-5'" />
        <template v-if="stock === 0">Stoc epuizat</template>
        <template v-else-if="added">Adăugat</template>
        <template v-else-if="compact">În coș</template>
        <template v-else>Adaugă în coș</template>
    </button>
</template>
