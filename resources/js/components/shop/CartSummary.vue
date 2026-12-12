<script setup lang="ts">
import { computed } from 'vue';
import { formatPrice } from '@/lib/shop';

const props = defineProps<{
    subtotal: number;
    shipping: number;
    total: number;
    freeShippingFrom: number;
}>();

/** Cât mai trebuie adăugat pentru livrare gratuită (0 dacă pragul e atins). */
const missing = computed(() =>
    Math.max(0, props.freeShippingFrom - props.subtotal),
);
const progress = computed(() =>
    Math.min(100, Math.round((props.subtotal / props.freeShippingFrom) * 100)),
);
</script>

<template>
    <!-- rezumatul comenzii, într-o placă închisă la culoare -->
    <div class="rounded-3xl bg-panel p-6 text-white md:p-8">
        <h2 class="text-2xl font-bold">{{ $t('Rezumat') }}</h2>

        <dl class="mt-6 space-y-3 text-sm">
            <div class="flex justify-between">
                <dt class="text-white/60">{{ $t('Subtotal') }}</dt>
                <dd class="font-medium">{{ formatPrice(subtotal) }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-white/60">{{ $t('Livrare') }}</dt>
                <dd class="font-medium">
                    {{
                        shipping === 0 ? $t('Gratuită') : formatPrice(shipping)
                    }}
                </dd>
            </div>
        </dl>

        <div v-if="missing > 0" class="mt-4">
            <p class="text-sm text-white/60">
                {{
                    $t('Mai adaugă {amount} pentru livrare gratuită.', {
                        amount: formatPrice(missing),
                    })
                }}
            </p>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/10">
                <div
                    class="h-full rounded-full bg-green-400 transition-all duration-500"
                    :style="{ width: `${progress}%` }"
                />
            </div>
        </div>

        <div
            class="mt-6 flex items-baseline justify-between border-t border-white/10 pt-6"
        >
            <span class="text-white/60">{{ $t('Total') }}</span>
            <span class="text-3xl font-bold">{{ formatPrice(total) }}</span>
        </div>

        <div class="mt-6">
            <slot />
        </div>
    </div>
</template>
