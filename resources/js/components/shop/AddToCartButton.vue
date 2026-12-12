<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { ShoppingBag } from 'lucide-vue-next';
import { ref } from 'vue';
import LoadingButton from '@/components/shop/LoadingButton.vue';
import { useOptimistic } from '@/composables/useOptimistic';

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
const { pendingCart } = useOptimistic();
const processing = ref(false);
// după adăugare, butonul arată o bifă timp de o secundă (confirmare vizuală)
const added = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

function add() {
    const quantity = props.quantity;

    router.post(
        `/cos/${props.productId}`,
        { quantity },
        {
            preserveScroll: true,
            onStart: () => {
                processing.value = true;
                // numărul din navbar crește imediat, fără să așteptăm serverul
                pendingCart.value += quantity;
            },
            onFinish: () => {
                processing.value = false;
                // serverul a trimis numărul real (cartCount); renunțăm la estimare
                pendingCart.value -= quantity;
            },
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
    <LoadingButton
        :variant="compact || stock === 0 ? 'outline' : 'primary'"
        :size="compact ? 'sm' : 'md'"
        :disabled="stock === 0"
        :loading="processing"
        :success="added"
        :success-text="$t('Adăugat')"
        @click="add"
    >
        <ShoppingBag :class="compact ? 'size-4' : 'size-5'" />
        <template v-if="stock === 0">{{
            $t(compact ? 'Epuizat' : 'Stoc epuizat')
        }}</template>
        <template v-else-if="compact">{{ $t('În coș') }}</template>
        <template v-else>{{ $t('Adaugă în coș') }}</template>
    </LoadingButton>
</template>
