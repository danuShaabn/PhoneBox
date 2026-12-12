<script setup lang="ts">
import { ArrowRight } from 'lucide-vue-next';
import BentoTile from '@/components/shop/BentoTile.vue';
import type { Category } from '@/types';

defineProps<{
    category: Category & { cover?: string | null };
}>();
</script>

<template>
    <BentoTile
        :color="category.color"
        :href="`/produse?category=${category.slug}`"
        class="p-0! md:p-0!"
    >
        <!-- poza unui produs din categorie umple placa; textul stă deasupra, jos -->
        <img
            v-if="category.cover"
            :src="category.cover"
            alt=""
            class="absolute inset-0 size-full object-cover transition-transform duration-500 ease-out-soft group-hover:scale-[1.04]"
        />
        <div
            class="relative mt-auto flex items-end justify-between gap-2 bg-linear-to-t from-black/55 to-transparent p-5 pt-16 text-white"
        >
            <div>
                <h3 class="text-2xl font-bold">{{ $t(category.name) }}</h3>
                <p class="text-sm text-white/75">
                    {{
                        $tc(
                            '{count} produs|{count} produse',
                            category.products_count ?? 0,
                        )
                    }}
                </p>
            </div>
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-xs bg-white text-[#0b0b0b] transition-transform duration-300 ease-out-soft group-hover:translate-x-1"
            >
                <ArrowRight class="size-4" />
            </span>
        </div>
    </BentoTile>
</template>
