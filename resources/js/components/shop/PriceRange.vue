<script setup lang="ts">
import Slider from '@vueform/slider';
import '@vueform/slider/themes/default.css';
import { computed } from 'vue';
import { formatPrice } from '@/lib/shop';

/**
 * Filtrul de preț: un slider cu două mânere (biblioteca @vueform/slider).
 * Valoarea se schimbă la eliberarea mânerului (lazy), deci catalogul nu se reîncarcă
 * la fiecare pixel tras. Un capăt lăsat la margine înseamnă „fără limită”.
 */
const props = defineProps<{
    placeholderMin: number;
    placeholderMax: number;
}>();

const min = defineModel<number | string | undefined>('min');
const max = defineModel<number | string | undefined>('max');

const range = computed<[number, number]>({
    get: (): [number, number] => [
        Number(min.value) || props.placeholderMin,
        Number(max.value) || props.placeholderMax,
    ],
    set: ([low, high]: [number, number]) => {
        min.value = low <= props.placeholderMin ? '' : low;
        max.value = high >= props.placeholderMax ? '' : high;
    },
});
</script>

<template>
    <div>
        <p
            class="mb-4 flex justify-between text-sm font-medium"
            aria-live="polite"
        >
            <span>{{ formatPrice(range[0]) }}</span>
            <span>{{ formatPrice(range[1]) }}</span>
        </p>
        <Slider
            v-model="range"
            :min="placeholderMin"
            :max="placeholderMax"
            :step="50"
            :tooltips="false"
            :lazy="true"
            :aria="{ 'aria-label': $t('Preț') }"
            class="price-slider mx-2"
        />
    </div>
</template>

<style>
/* culorile sliderului, din tokenii site-ului */
.price-slider {
    --slider-connect-bg: var(--accent);
    --slider-bg: color-mix(in srgb, var(--ink) 15%, transparent);
    --slider-handle-bg: var(--tile);
    --slider-handle-ring-color: color-mix(
        in srgb,
        var(--accent) 35%,
        transparent
    );
    --slider-handle-width: 20px;
    --slider-handle-height: 20px;
    --slider-handle-shadow: 0 0 0 2px var(--accent);
    --slider-handle-shadow-active: 0 0 0 3px var(--accent);
    --slider-height: 4px;
}
</style>
