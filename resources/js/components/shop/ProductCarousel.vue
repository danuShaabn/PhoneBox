<script setup lang="ts">
import emblaCarouselVue from 'embla-carousel-vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import ProductCard from '@/components/shop/ProductCard.vue';
import type { Product } from '@/types';

/**
 * Carusel de produse (biblioteca Embla): se trage cu mouse-ul sau cu degetul,
 * iar săgețile se dezactivează la capete.
 */
defineProps<{
    products: Product[];
    /** linkul „vezi tot” din dreapta titlului */
    moreHref?: string;
    moreLabel?: string;
}>();

const [viewport, embla] = emblaCarouselVue({
    align: 'start',
    dragFree: true,
    containScroll: 'trimSnaps',
});

const canPrev = ref(false);
const canNext = ref(false);

function update() {
    canPrev.value = embla.value?.canScrollPrev() ?? false;
    canNext.value = embla.value?.canScrollNext() ?? false;
}

onMounted(() => {
    embla.value?.on('select', update).on('reInit', update).on('scroll', update);
    update();
});
</script>

<template>
    <section>
        <div
            class="mb-6 flex flex-wrap items-baseline justify-between gap-2 border-t-2 border-ink pt-4"
        >
            <slot name="heading" />
            <div class="flex items-center gap-2">
                <a
                    v-if="moreHref"
                    :href="moreHref"
                    class="mr-2 text-sm font-medium text-accent hover:underline"
                >
                    {{ moreLabel ?? $t('Vezi tot') }}
                </a>
                <button
                    type="button"
                    class="flex size-11 press items-center justify-center rounded-xs border border-ink/15 bg-tile hover:bg-ink/5 disabled:opacity-30"
                    :aria-label="$t('Produsele anterioare')"
                    :disabled="!canPrev"
                    @click="embla?.scrollPrev()"
                >
                    <ChevronLeft class="size-5" />
                </button>
                <button
                    type="button"
                    class="flex size-11 press items-center justify-center rounded-xs border border-ink/15 bg-tile hover:bg-ink/5 disabled:opacity-30"
                    :aria-label="$t('Produsele următoare')"
                    :disabled="!canNext"
                    @click="embla?.scrollNext()"
                >
                    <ChevronRight class="size-5" />
                </button>
            </div>
        </div>

        <!-- Embla: „viewport” ascunde ce iese din cadru; rândul din interior se trage -->
        <div
            ref="viewport"
            class="-mx-4 cursor-grab overflow-hidden px-4 active:cursor-grabbing"
        >
            <div class="flex gap-4">
                <ProductCard
                    v-for="product in products"
                    :key="product.id"
                    :product="product"
                    class="w-64 shrink-0"
                />
            </div>
        </div>
    </section>
</template>
