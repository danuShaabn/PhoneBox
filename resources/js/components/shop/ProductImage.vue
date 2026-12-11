<script setup lang="ts">
import { computed } from 'vue';
import { categoryBg, categoryIcon } from '@/lib/shop';
import type { Product } from '@/types';

const props = defineProps<{
    product: Product;
    size?: 'md' | 'lg';
}>();

const bg = computed(() =>
    props.product.category
        ? categoryBg[props.product.category.color]
        : 'bg-lavender',
);
const icon = computed(() => categoryIcon(props.product.category?.slug));
</script>

<template>
    <!-- imaginea produsului pe fundalul pastel al categoriei; dacă lipsește, o iconiță -->
    <div class="flex items-center justify-center overflow-hidden" :class="bg">
        <img
            v-if="product.image_url"
            :src="product.image_url"
            :alt="product.name"
            class="size-full object-contain p-6 transition duration-300 group-hover:-translate-y-1"
        />
        <component
            :is="icon"
            v-else
            :class="size === 'lg' ? 'size-32' : 'size-16'"
            class="text-ink/25 transition duration-300 group-hover:-translate-y-1"
            stroke-width="1.25"
        />
    </div>
</template>
