<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import BentoTile from '@/components/shop/BentoTile.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import { formatPrice, productName } from '@/lib/shop';
import type { Product } from '@/types';

defineProps<{
    product: Product;
}>();

/** Timpul rămas până la miezul nopții, când se schimbă oferta zilei. */
const remaining = ref('00:00:00');
let timer: ReturnType<typeof setInterval> | undefined;

function tick() {
    const now = new Date();
    const midnight = new Date(now);
    midnight.setHours(24, 0, 0, 0);

    const total = Math.max(
        0,
        Math.floor((midnight.getTime() - now.getTime()) / 1000),
    );
    const pad = (value: number) => String(value).padStart(2, '0');

    remaining.value = [
        Math.floor(total / 3600),
        Math.floor((total % 3600) / 60),
        total % 60,
    ]
        .map(pad)
        .join(':');
}

onMounted(() => {
    tick();
    timer = setInterval(tick, 1000);
});

// oprim cronometrul când utilizatorul pleacă de pe pagină
onUnmounted(() => clearInterval(timer));
</script>

<template>
    <BentoTile color="dark" class="flex-row! gap-5 p-5! md:p-6!">
        <Link
            :href="`/produse/${product.slug}`"
            class="group hidden w-36 shrink-0 overflow-hidden rounded-2xl sm:block md:w-44"
            tabindex="-1"
            aria-hidden="true"
        >
            <ProductImage :product="product" class="size-full" />
        </Link>

        <div class="flex min-w-0 flex-1 flex-col">
            <div class="flex items-baseline justify-between gap-3">
                <p class="text-sm font-medium text-white/60">
                    {{ $t('Oferta zilei') }}
                </p>
                <!-- tabular-nums: cifrele au aceeași lățime, ca să nu „sară” textul -->
                <p
                    class="text-sm text-white/60 tabular-nums"
                    :aria-label="$t('Timp rămas până la finalul ofertei')"
                >
                    {{ $t('se încheie în') }}
                    <span class="font-semibold text-white">{{
                        remaining
                    }}</span>
                </p>
            </div>

            <h3 class="mt-2 line-clamp-2 text-2xl font-bold">
                {{ productName(product.name) }}
            </h3>

            <div
                class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-4"
            >
                <div class="flex flex-wrap items-baseline gap-2">
                    <span class="font-display text-3xl font-bold">{{
                        formatPrice(product.price)
                    }}</span>
                    <span
                        v-if="product.old_price"
                        class="text-white/50 line-through"
                    >
                        {{ formatPrice(product.old_price) }}
                    </span>
                    <span
                        v-if="product.discount_percent"
                        class="rounded-md bg-sale px-2 py-0.5 text-xs font-bold text-sale-ink"
                    >
                        −{{ product.discount_percent }}%
                    </span>
                </div>
                <Link
                    :href="`/produse/${product.slug}`"
                    class="press rounded-xs bg-white px-5 py-2.5 text-sm font-medium text-[#0b0b0b] hover:bg-white/90"
                >
                    {{ $t('Vezi oferta') }}
                </Link>
            </div>
        </div>
    </BentoTile>
</template>
