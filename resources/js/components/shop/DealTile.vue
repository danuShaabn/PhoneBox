<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import BentoTile from '@/components/shop/BentoTile.vue';
import { formatPrice } from '@/lib/shop';
import type { Product } from '@/types';

defineProps<{
    product: Product;
}>();

/** Timpul rămas până la miezul nopții, când se schimbă oferta zilei. */
const remaining = ref({ hours: '00', minutes: '00', seconds: '00' });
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

    remaining.value = {
        hours: pad(Math.floor(total / 3600)),
        minutes: pad(Math.floor((total % 3600) / 60)),
        seconds: pad(total % 60),
    };
}

onMounted(() => {
    tick();
    timer = setInterval(tick, 1000);
});

// oprim cronometrul când utilizatorul pleacă de pe pagină
onUnmounted(() => clearInterval(timer));

const units = [
    { key: 'hours', label: 'ore' },
    { key: 'minutes', label: 'min' },
    { key: 'seconds', label: 'sec' },
] as const;
</script>

<template>
    <BentoTile
        color="dark"
        class="justify-between gap-4 sm:flex-row sm:items-end"
    >
        <div class="min-w-0">
            <p class="text-sm font-medium text-white/60">Oferta zilei</p>
            <h3 class="mt-1 line-clamp-2 text-2xl font-bold">
                {{ product.name }}
            </h3>
            <div class="mt-2 flex flex-wrap items-baseline gap-2">
                <span class="text-2xl font-bold">{{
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
                    class="rounded-full bg-rose px-2.5 py-0.5 text-xs font-bold text-rose-ink"
                >
                    -{{ product.discount_percent }}%
                </span>
            </div>
        </div>

        <div class="flex shrink-0 flex-col gap-3 sm:items-end">
            <!-- tabular-nums: cifrele au aceeași lățime, ca să nu „sară” textul la fiecare secundă -->
            <div
                class="flex gap-2 tabular-nums"
                aria-label="Timp rămas până la finalul ofertei"
            >
                <div
                    v-for="unit in units"
                    :key="unit.key"
                    class="min-w-14 rounded-2xl bg-white/10 px-2 py-1.5 text-center"
                >
                    <span class="block text-xl font-bold">{{
                        remaining[unit.key]
                    }}</span>
                    <span class="block text-[11px] text-white/50">{{
                        unit.label
                    }}</span>
                </div>
            </div>
            <Link
                :href="`/produse/${product.slug}`"
                class="press rounded-full bg-white px-5 py-2.5 text-center text-sm font-medium text-[#111111] hover:bg-white/90"
            >
                Vezi oferta
            </Link>
        </div>
    </BentoTile>
</template>
