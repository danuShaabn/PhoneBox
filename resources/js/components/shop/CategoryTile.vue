<script setup lang="ts">
import { ArrowRight } from 'lucide-vue-next';
import BentoTile from '@/components/shop/BentoTile.vue';
import { categoryIcon } from '@/lib/shop';
import type { Category } from '@/types';

defineProps<{
    category: Category;
}>();
</script>

<template>
    <BentoTile
        :color="category.color"
        :href="`/produse?category=${category.slug}`"
    >
        <component
            :is="categoryIcon(category.slug)"
            class="size-10 text-ink/70 transition duration-300 ease-out-soft group-hover:-translate-y-1"
            stroke-width="1.5"
        />
        <div class="mt-auto flex items-end justify-between gap-2">
            <div>
                <h3 class="text-2xl font-bold">{{ category.name }}</h3>
                <p class="text-sm text-ink-muted">
                    {{ category.products_count }} produse
                </p>
            </div>
            <!-- săgeata alunecă puțin spre dreapta la hover: arată că placa e clicabilă -->
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-tile/70 transition duration-300 ease-out-soft group-hover:translate-x-1"
            >
                <ArrowRight class="size-4" />
            </span>
        </div>
    </BentoTile>
</template>
